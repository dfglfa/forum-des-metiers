import { Fragment, Suspense, use, useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { fetchAdminSchedule, updateScheduleRow } from '../../api/admin'
import type { AdminSchedule, AdminScheduleRow, AdminScheduleSpeaker } from '../../api/admin'
import styles from './AdminListPage.module.css'
import TopBar from '../../components/TopBar'

function SpeakerLink({ speaker }: { speaker: AdminScheduleSpeaker }) {
  return <Link to={`/admin/consultants/${speaker.id}`}>{speaker.name}</Link>
}

/** Input that saves on blur or Enter; Escape restores the stored value. */
function EditableCell({
  tagId,
  field,
  initial,
  label,
}: {
  tagId: number
  field: 'room' | 'capacity'
  initial: string
  label: string
}) {
  const { t } = useTranslation()
  const [saved, setSaved] = useState(initial)
  const [value, setValue] = useState(initial)
  const [error, setError] = useState(false)

  async function save() {
    const next = value.trim()
    if (next === saved) {
      setValue(saved)
      setError(false)
      return
    }
    try {
      const row = await updateScheduleRow(
        tagId,
        field === 'room' ? { room: next || null } : { capacity: Number(next) },
      )
      const stored = String(row[field] ?? '')
      setSaved(stored)
      setValue(stored)
      setError(false)
    } catch {
      setError(true)
    }
  }

  return (
    <>
      <input
        className={field === 'room' ? styles.roomInput : styles.capacityInput}
        type={field === 'capacity' ? 'number' : 'text'}
        min={field === 'capacity' ? 1 : undefined}
        maxLength={field === 'room' ? 100 : undefined}
        aria-label={label}
        aria-invalid={error}
        value={value}
        onChange={e => setValue(e.target.value)}
        onBlur={save}
        onKeyDown={e => {
          if (e.key === 'Enter') e.currentTarget.blur()
          if (e.key === 'Escape') setValue(saved)
        }}
      />
      {error && <p className={styles.tagError}>{t('admin.schedule.errorSave')}</p>}
    </>
  )
}

function ScheduleRow({ row }: { row: AdminScheduleRow }) {
  const { t } = useTranslation()

  return (
    <tr>
      <th scope="row" className={styles.rowHeader}>{row.name}</th>
      {row.speakers.map((speakers, i) => (
        <td key={i} className={styles.speakerCell}>
          {speakers.length === 0 ? '—' : speakers.map(speaker => <div key={speaker.id}><SpeakerLink speaker={speaker} /></div>)}
          {(speakers.length > 0 || row.student_counts[i] > 0) && (
            <div className={styles.studentCount}>{t('admin.schedule.students', { count: row.student_counts[i] })}</div>
          )}
        </td>
      ))}
      <td>
        <EditableCell tagId={row.id} field="room" initial={row.room ?? ''} label={`${t('admin.schedule.room')} ${row.name}`} />
      </td>
      <td>
        <EditableCell tagId={row.id} field="capacity" initial={String(row.capacity)} label={`${t('admin.schedule.capacity')} ${row.name}`} />
      </td>
      <td>{row.interested_count}</td>
    </tr>
  )
}

function ScheduleTable({ dataPromise }: { dataPromise: Promise<AdminSchedule> }) {
  const { slots, rows, untagged } = use(dataPromise)
  const { t, i18n } = useTranslation()

  if (rows.length === 0) {
    return <p className={styles.empty}>{t('admin.noData')}</p>
  }

  const sorted = [...rows].sort((a, b) => a.name.localeCompare(b.name, i18n.language))

  return (
    <>
      {untagged.length > 0 && (
        <p className={styles.summary}>
          {t('admin.schedule.untagged')}{' '}
          {untagged.map((speaker, i) => (
            <Fragment key={speaker.id}>{i > 0 && ', '}<SpeakerLink speaker={speaker} /></Fragment>
          ))}
        </p>
      )}
      <div className={styles.tableScroll}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th>{t('admin.columns.topic')}</th>
              {slots.map(slot => <th key={slot.id}>{slot.start_time}–{slot.end_time}</th>)}
              <th>{t('admin.schedule.room')}</th>
              <th>{t('admin.schedule.capacity')}</th>
              <th>{t('admin.schedule.interested')}</th>
            </tr>
          </thead>
          <tbody>
            {sorted.map(row => <ScheduleRow key={row.id} row={row} />)}
          </tbody>
        </table>
      </div>
    </>
  )
}

export default function SchedulePage() {
  const { t } = useTranslation()
  const [dataPromise] = useState(() => fetchAdminSchedule())

  return (
    <div className={styles.page}>
      <TopBar backTo="/dashboard" backLabel={t('admin.backToDashboard')} />
      <main className={`${styles.main} ${styles.mainWide}`}>
        <h1 className={styles.title}>{t('admin.scheduleOverview')}</h1>
        <Suspense fallback={<p className={styles.empty}>…</p>}>
          <ScheduleTable dataPromise={dataPromise} />
        </Suspense>
      </main>
    </div>
  )
}
