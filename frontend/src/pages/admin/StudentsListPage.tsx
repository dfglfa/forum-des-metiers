import { Suspense, use, useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { deleteStudent, fetchAdminStudents, updateStudentParticipation } from '../../api/admin'
import type { AdminStudent } from '../../api/admin'
import { useSortableData } from '../../hooks/useSortableData'
import SortableHeader from '../../components/SortableHeader'
import styles from './AdminListPage.module.css'
import TopBar from '../../components/TopBar'
import ConfirmDialog from '../../components/ConfirmDialog'

type StudentColumn = 'last_name' | 'first_name' | 'ldap_username' | 'class' | 'last_login_at'

function StudentTable({ dataPromise }: { dataPromise: Promise<AdminStudent[]> }) {
  const initial = use(dataPromise)
  const { t } = useTranslation()
  const [students, setStudents] = useState(initial)
  const [toDelete, setToDelete] = useState<AdminStudent | null>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const { sorted, sortKey, direction, requestSort } = useSortableData<AdminStudent, StudentColumn>(students, {
    last_name: s => s.last_name,
    first_name: s => s.first_name,
    ldap_username: s => s.ldap_username,
    class: s => s.class,
    last_login_at: s => s.last_login_at ? new Date(s.last_login_at).getTime() : null,
  })

  async function handleDelete() {
    if (!toDelete) return
    setBusy(true)
    setError(null)
    try {
      await deleteStudent(toDelete.id)
      setStudents(prev => prev.filter(s => s.id !== toDelete.id))
    } catch {
      setError(t('admin.studentDelete.error'))
    } finally {
      setBusy(false)
      setToDelete(null)
    }
  }

  async function toggleParticipation(student: AdminStudent) {
    setBusy(true)
    setError(null)
    try {
      const { is_participating } = await updateStudentParticipation(student.id, !student.is_participating)
      setStudents(prev => prev.map(s => s.id === student.id ? { ...s, is_participating } : s))
    } catch {
      setError(t('admin.studentParticipation.error'))
    } finally {
      setBusy(false)
    }
  }

  if (students.length === 0) {
    return <p className={styles.empty}>{t('admin.noData')}</p>
  }

  return (
    <>
    {error && <p role="alert" className={styles.empty}>{error}</p>}
    <table className={styles.table}>
      <thead>
        <tr>
          <SortableHeader className={styles.sortableTh} label={t('admin.columns.lastName')} sortKey="last_name" activeKey={sortKey} direction={direction} onSort={requestSort} />
          <SortableHeader className={styles.sortableTh} label={t('admin.columns.firstName')} sortKey="first_name" activeKey={sortKey} direction={direction} onSort={requestSort} />
          <SortableHeader className={styles.sortableTh} label={t('admin.columns.ldapUsername')} sortKey="ldap_username" activeKey={sortKey} direction={direction} onSort={requestSort} />
          <SortableHeader className={styles.sortableTh} label={t('admin.columns.class')} sortKey="class" activeKey={sortKey} direction={direction} onSort={requestSort} />
          <SortableHeader className={styles.sortableTh} label={t('admin.columns.lastLogin')} sortKey="last_login_at" activeKey={sortKey} direction={direction} onSort={requestSort} />
          <th />
        </tr>
      </thead>
      <tbody>
        {sorted.map(s => (
          <tr key={s.id} className={s.is_participating ? undefined : styles.absentRow}>
            <td>{s.last_name ?? '—'}</td>
            <td>{s.first_name ?? '—'}</td>
            <td>{s.ldap_username ?? '—'}</td>
            <td>{s.class ?? '—'}</td>
            <td>{s.last_login_at ? new Date(s.last_login_at).toLocaleString() : t('admin.columns.neverLoggedIn')}</td>
            <td className={styles.buttonCell}>
              <button className={styles.tagEditBtn} disabled={busy} onClick={() => toggleParticipation(s)}>
                {s.is_participating ? t('admin.studentParticipation.markAbsent') : t('admin.studentParticipation.markPresent')}
              </button>
              <button className={styles.deleteBtn} onClick={() => setToDelete(s)}>
                {t('admin.studentDelete.deleteButton')}
              </button>
            </td>
          </tr>
        ))}
      </tbody>
    </table>
    {toDelete && (
      <ConfirmDialog
        title={t('admin.studentDelete.dialogTitle', { name: toDelete.name })}
        description={t('admin.studentDelete.dialogDesc')}
        warning={t('admin.studentDelete.dialogWarning')}
        cancelLabel={t('admin.phase.cancel')}
        confirmLabel={busy ? t('admin.studentDelete.deleting') : t('admin.studentDelete.confirm')}
        busy={busy}
        onCancel={() => setToDelete(null)}
        onConfirm={handleDelete}
      />
    )}
    </>
  )
}

export default function StudentsListPage() {
  const { t } = useTranslation()
  const [dataPromise] = useState(() => fetchAdminStudents())

  return (
    <div className={styles.page}>
      <TopBar backTo="/dashboard" backLabel={t('admin.backToDashboard')} />
      <main className={styles.main}>
        <div className={styles.titleRow}>
          <h1 className={styles.title} style={{ margin: 0 }}>{t('admin.studentsOverview')}</h1>
          <div className={styles.actions}>
            <Link to="/admin/students/import" className={styles.primaryBtn}>{t('admin.studentImport.title')}</Link>
          </div>
        </div>
        <Suspense fallback={<p className={styles.empty}>…</p>}>
          <StudentTable dataPromise={dataPromise} />
        </Suspense>
      </main>
    </div>
  )
}
