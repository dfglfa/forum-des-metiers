import { Fragment, Suspense, use, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { assignRandomSelections, assignTopics, downloadStudentSchedulePdf, fetchAdminStudents } from '../../api/admin'
import type { AdminStudent } from '../../api/admin'
import { fetchConfig } from '../../api/config'
import type { AppConfig } from '../../api/config'
import { MAX_TAG_SELECTIONS } from '../../api/studentSelection'
import { useSortableData } from '../../hooks/useSortableData'
import SortableHeader from '../../components/SortableHeader'
import { isVoluntaryClass } from '../../utils/isVoluntaryClass'
import styles from './AdminListPage.module.css'
import TopBar from '../../components/TopBar'
import ConfirmDialog from '../../components/ConfirmDialog'

type StudentColumn = 'last_name' | 'first_name' | 'class'

const PRIORITIES = Array.from({ length: MAX_TAG_SELECTIONS }, (_, i) => i)

function StudentStats({ students }: { students: AdminStudent[] }) {
  const { t, i18n } = useTranslation()
  const neverLoggedIn = students.filter(s => !s.last_login_at).length
  const perClass = new Map<string, number>()
  for (const s of students) {
    const name = s.class || t('admin.studentStats.noClass')
    perClass.set(name, (perClass.get(name) ?? 0) + 1)
  }
  const classes = [...perClass].sort(([a], [b]) => a.localeCompare(b, i18n.language, { numeric: true }))
  const percentFormat = new Intl.NumberFormat(i18n.language, { style: 'percent', maximumFractionDigits: 1 })
  const share = (count: number) => percentFormat.format(students.length ? count / students.length : 0)
  const percent = share(neverLoggedIn)
  const perSelectionCount = Array.from({ length: MAX_TAG_SELECTIONS + 1 }, (_, n) =>
    students.filter(s => s.tag_preferences.length === n).length,
  )

  return (
    <>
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
    <table className={`${styles.table} ${styles.statsTable}`}>
      <thead>
        <tr>
          <th>{t('admin.studentStats.selectionCount')}</th>
          <th>{t('admin.studentStats.studentCount')}</th>
        </tr>
      </thead>
      <tbody>
        {perSelectionCount.map((count, n) => (
          <tr key={n}>
            <td>{n}</td>
            <td>{count} ({share(count)})</td>
          </tr>
        ))}
      </tbody>
    </table>
    </>
  )
}

function SlotTime({ assignment }: { assignment: AdminStudent['assignments'][number] }) {
  const { start_time, end_time } = assignment.slot_option
  return <div className={styles.slotTime}>{start_time}–{end_time}</div>
}

function AssignmentTable({ dataPromise }: { dataPromise: Promise<[AdminStudent[], AppConfig]> }) {
  const [initial, config] = use(dataPromise)
  const { t } = useTranslation()
  const [students, setStudents] = useState(initial)
  const [confirmRandom, setConfirmRandom] = useState(false)
  const [confirmAssign, setConfirmAssign] = useState(false)
  const [incomplete, setIncomplete] = useState(0)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [pdfLoading, setPdfLoading] = useState(false)
  const { sorted, sortKey, direction, requestSort } = useSortableData<AdminStudent, StudentColumn>(students, {
    last_name: s => s.last_name,
    first_name: s => s.first_name,
    class: s => s.class,
  })

  async function handleAssignRandom() {
    setBusy(true)
    setError(null)
    try {
      await assignRandomSelections()
      setStudents(await fetchAdminStudents())
    } catch {
      setError(t('admin.randomSelections.error'))
    } finally {
      setBusy(false)
      setConfirmRandom(false)
    }
  }

  async function handleAssignTopics() {
    setBusy(true)
    setError(null)
    try {
      const result = await assignTopics()
      setIncomplete(result.incomplete_count)
      setStudents(await fetchAdminStudents())
    } catch {
      setError(t('admin.assignTopics.error'))
    } finally {
      setBusy(false)
      setConfirmAssign(false)
    }
  }

  async function handleSchedulePdf() {
    setPdfLoading(true)
    setError(null)
    try {
      await downloadStudentSchedulePdf()
    } catch {
      setError(t('admin.schedulePdf.error'))
    } finally {
      setPdfLoading(false)
    }
  }

  // Assigned topics that are not among the student's own choices get a column of their own.
  const otherTopics = (s: AdminStudent) =>
    s.assignments.filter(a => !s.tag_preferences.some(p => p.tag_id === a.tag_id))
  const showOtherTopics = students.some(s => otherTopics(s).length > 0)

  if (students.length === 0) {
    return <p className={styles.empty}>{t('admin.noData')}</p>
  }

  return (
    <>
    <StudentStats students={students.filter(s => s.is_participating)} />
    {error && <p role="alert" className={styles.empty}>{error}</p>}
    {incomplete > 0 && <p role="alert" className={styles.empty}>{t('admin.assignTopics.incomplete', { count: incomplete })}</p>}
    {config.current_phase === 'conference' && (
      <div className={styles.tableActions}>
        {students.some(s => s.assignments.length > 0) && (
          <button type="button" className={styles.secondaryBtn} onClick={handleSchedulePdf} disabled={pdfLoading} aria-busy={pdfLoading}>
            {pdfLoading && <span className={styles.spinner} aria-hidden="true" />}
            {t(pdfLoading ? 'admin.profilesPdfLoading' : 'admin.schedulePdf.button')}
          </button>
        )}
        <button className={styles.warningBtn} onClick={() => setConfirmRandom(true)}>
          {t('admin.randomSelections.button')}
        </button>
        <button className={styles.primaryBtn} onClick={() => setConfirmAssign(true)}>
          {t('admin.assignTopics.button')}
        </button>
      </div>
    )}
    <div className={styles.tableScroll}>
      <table className={`${styles.table} ${styles.assignmentTable}`}>
        <thead>
          <tr>
            <SortableHeader className={styles.sortableTh} label={t('admin.columns.lastName')} sortKey="last_name" activeKey={sortKey} direction={direction} onSort={requestSort} />
            <SortableHeader className={styles.sortableTh} label={t('admin.columns.firstName')} sortKey="first_name" activeKey={sortKey} direction={direction} onSort={requestSort} />
            <SortableHeader className={styles.sortableTh} label={t('admin.columns.class')} sortKey="class" activeKey={sortKey} direction={direction} onSort={requestSort} />
            {PRIORITIES.map(i => <th key={i}>{t('admin.columns.topicNumber', { number: i + 1 })}</th>)}
            {showOtherTopics && <th>{t('admin.columns.otherTopics')}</th>}
          </tr>
        </thead>
        <tbody>
          {sorted.map(s => (
            <tr key={s.id} className={s.is_participating ? undefined : styles.absentRow}>
              <td>{s.last_name ?? '—'}</td>
              <td>{s.first_name ?? '—'}</td>
              <td>{s.class ?? '—'}</td>
              {PRIORITIES.map(i => {
                const preference = s.tag_preferences[i]
                const assigned = s.assignments.find(a => a.tag_id === preference?.tag_id)
                return (
                  <td key={i} className={assigned ? styles.assignedCell : undefined}>
                    {preference?.tag.name ?? '—'}
                    {assigned && <SlotTime assignment={assigned} />}
                  </td>
                )
              })}
              {showOtherTopics && (
                <td className={otherTopics(s).length > 0 ? styles.assignedCell : undefined}>
                  {otherTopics(s).map(a => <div key={a.id}>{a.tag.name}<SlotTime assignment={a} /></div>)}
                </td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
    {confirmAssign && (
      <ConfirmDialog
        title={t('admin.assignTopics.dialogTitle')}
        description={t('admin.assignTopics.dialogDesc')}
        warning={t('admin.assignTopics.dialogWarning')}
        cancelLabel={t('admin.phase.cancel')}
        confirmLabel={busy ? t('admin.assignTopics.assigning') : t('admin.assignTopics.confirm')}
        busy={busy}
        onCancel={() => setConfirmAssign(false)}
        onConfirm={handleAssignTopics}
      />
    )}
    {confirmRandom && (
      <ConfirmDialog
        title={t('admin.randomSelections.dialogTitle')}
        description={t('admin.randomSelections.dialogDesc', { count: students.filter(s => s.is_participating && !isVoluntaryClass(s.class) && s.tag_preferences.length < MAX_TAG_SELECTIONS).length })}
        warning={t('admin.randomSelections.dialogWarning')}
        cancelLabel={t('admin.phase.cancel')}
        confirmLabel={busy ? t('admin.randomSelections.assigning') : t('admin.randomSelections.confirm')}
        busy={busy}
        onCancel={() => setConfirmRandom(false)}
        onConfirm={handleAssignRandom}
      />
    )}
    </>
  )
}

export default function TopicAssignmentPage() {
  const { t } = useTranslation()
  const [dataPromise] = useState(() => Promise.all([fetchAdminStudents(), fetchConfig()]))

  return (
    <div className={styles.page}>
      <TopBar backTo="/dashboard" backLabel={t('admin.backToDashboard')} />
      <main className={`${styles.main} ${styles.mainWide}`}>
        <h1 className={styles.title}>{t('admin.topicAssignment')}</h1>
        <Suspense fallback={<p className={styles.empty}>…</p>}>
          <AssignmentTable dataPromise={dataPromise} />
        </Suspense>
      </main>
    </div>
  )
}
