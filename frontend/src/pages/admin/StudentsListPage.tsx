import { Fragment, Suspense, use, useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { deleteStudent, fetchAdminStudents } from '../../api/admin'
import type { User } from '../../api/auth'
import { useSortableData } from '../../hooks/useSortableData'
import SortableHeader from '../../components/SortableHeader'
import styles from './AdminListPage.module.css'
import TopBar from '../../components/TopBar'
import ConfirmDialog from '../../components/ConfirmDialog'

type StudentColumn = 'last_name' | 'first_name' | 'ldap_username' | 'class' | 'last_login_at'

function StudentStats({ students }: { students: User[] }) {
  const { t, i18n } = useTranslation()
  const neverLoggedIn = students.filter(s => !s.last_login_at).length
  const perClass = new Map<string, number>()
  for (const s of students) {
    const name = s.class || t('admin.studentStats.noClass')
    perClass.set(name, (perClass.get(name) ?? 0) + 1)
  }
  const classes = [...perClass].sort(([a], [b]) => a.localeCompare(b, i18n.language, { numeric: true }))
  const percent = new Intl.NumberFormat(i18n.language, { style: 'percent', maximumFractionDigits: 1 })
    .format(neverLoggedIn / students.length)

  return (
    <div className={styles.summary}>
      <p>{t('admin.studentStats.total', { count: students.length })}</p>
      <p>{t('admin.studentStats.neverLoggedIn', { count: neverLoggedIn, percent })}</p>
      <p>
        {t('admin.studentStats.classes')}{' '}
        {classes.map(([name, count], i) => (
          <Fragment key={name}>{i > 0 && ', '}<strong>{name}</strong> ({count})</Fragment>
        ))}
      </p>
    </div>
  )
}

function StudentTable({ dataPromise }: { dataPromise: Promise<User[]> }) {
  const initial = use(dataPromise)
  const { t } = useTranslation()
  const [students, setStudents] = useState(initial)
  const [toDelete, setToDelete] = useState<User | null>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const { sorted, sortKey, direction, requestSort } = useSortableData<User, StudentColumn>(students, {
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

  if (students.length === 0) {
    return <p className={styles.empty}>{t('admin.noData')}</p>
  }

  return (
    <>
    <StudentStats students={students} />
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
          <tr key={s.id}>
            <td>{s.last_name ?? '—'}</td>
            <td>{s.first_name ?? '—'}</td>
            <td>{s.ldap_username ?? '—'}</td>
            <td>{s.class ?? '—'}</td>
            <td>{s.last_login_at ? new Date(s.last_login_at).toLocaleString() : t('admin.columns.neverLoggedIn')}</td>
            <td>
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
