import type { Ref } from 'react'
import { Suspense, use, useRef, useState } from 'react'
import { Trans, useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import mainImage from '../../public/fdm.png'
import type { AppConfig } from '../api/config'
import { fetchConfig } from '../api/config'
import { fetchConsultantProfile } from '../api/profile'
import { fetchSeries } from '../api/series'
import { buildSlotGroups, fetchConsultantSession } from '../api/session'
import { fetchSlotOptions } from '../api/slotOptions'
import type { StudentSelectionData } from '../api/studentSelection'
import { fetchStudentSelection, MAX_TAG_SELECTIONS } from '../api/studentSelection'
import { fetchConsultantSchedule } from '../api/consultantSchedule'
import type { ConsultantScheduleEntry } from '../api/consultantSchedule'
import { fetchStudentSchedule } from '../api/studentSchedule'
import type { StudentScheduleEntry } from '../api/studentSchedule'
import TopBar from '../components/TopBar'
import { isVoluntaryClass } from '../utils/isVoluntaryClass'
import { useAuth } from '../contexts/AuthContext'
import { formatPhaseDate } from '../utils/formatPhaseDate'
import type { FormHandle } from '../utils/formHandle'
import { getFirstName } from '../utils/getFirstName'
import { getTimeOfDay } from '../utils/timeOfDay'
import { ProfileForm } from './ConsultantProfilePage'
import { SessionForm, SessionReadOnly } from './ConsultantSessionPage'
import styles from './DashboardPage.module.css'

const configPromise = fetchConfig()

export default function DashboardPage() {
  const { user } = useAuth()

  if (!user) return null

  return (
    <div className={styles.page}>
      <TopBar />

      <main className={styles.main}>
        <Suspense fallback={<div style={{ padding: '2rem', textAlign: 'center' }}>…</div>}>
          {user.role === 'student' && <StudentDashboard name={user.name} className={user.class} />}
          {user.role === 'consultant' && <ConsultantDashboard name={user.name} />}
          {user.role === 'admin' && <AdminDashboard name={user.name} />}
        </Suspense>
      </main>
    </div>
  )
}

const STUDENT_GREETING_KEYS = {
  morning: 'dashboard.greetingStudentMorning',
  day: 'dashboard.greetingStudentDay',
  evening: 'dashboard.greetingStudentEvening',
}

// Classes starting with "T" are the "Terminale", for which participation is voluntary.
function ParticipationNotice({ className }: { className: string | null }) {
  if (!className) return null
  const key = isVoluntaryClass(className) ? 'dashboard.participationVoluntary' : 'dashboard.participationMandatory'
  return (
    <p className={styles.subtitle}>
      <Trans i18nKey={key} values={{ className }} components={{ strong: <strong /> }} />
    </p>
  )
}

function StudentDashboard({ name, className }: { name: string; className: string | null }) {
  const { t } = useTranslation()
  const config = use(configPromise)
  const phase = config.current_phase
  const greeting = t(STUDENT_GREETING_KEYS[getTimeOfDay()], { name: getFirstName(name) })
  const [selectionPromise] = useState(fetchStudentSelection)
  const [schedulePromise] = useState(fetchStudentSchedule)

  if (phase === 'preparation') {
    return (
      <div className={styles.card}>
        <img className={styles.banner} src={mainImage} alt="" />
        <h2 className={styles.greeting}>{greeting}</h2>
        <p className={styles.subtitle}>{t('dashboard.prepIntro')}</p>
        <ParticipationNotice className={className} />
        <p className={styles.subtitle}>
          {config.selection_phase_start
            ? <Trans i18nKey="dashboard.prepSelectionInfo" values={{ date: formatPhaseDate(config.selection_phase_start, false) }} components={{ strong: <strong /> }} />
            : t('dashboard.prepSelectionInfoUnknown')}
        </p>
        <p className={styles.subtitle}>
          {config.conference_phase_start
            ? <Trans i18nKey="dashboard.prepConferenceInfo" values={{ date: formatPhaseDate(config.conference_phase_start, false) }} components={{ strong: <strong /> }} />
            : t('dashboard.prepConferenceInfoUnknown')}
        </p>
        <p className={styles.subtitle}>{t('dashboard.prepDirectoryInfo')}</p>
        <Link to="/consultants" className={styles.primaryBtn}>{t('dashboard.prepDirectoryButton')}</Link>
      </div>
    )
  }

  if (phase === 'conference') {
    return (
      <div className={styles.card}>
        <img className={styles.banner} src={mainImage} alt="" />
        <h2 className={styles.greeting}>{greeting}</h2>
        <Suspense fallback={null}>
          <StudentSchedule schedulePromise={schedulePromise} />
        </Suspense>
      </div>
    )
  }

  // selection phase
  return (
    <div className={styles.card}>
      <img className={styles.banner} src={mainImage} alt="" />
      <h2 className={styles.greeting}>{greeting}</h2>
      <p className={styles.subtitle}>{t('dashboard.welcome')}</p>
      <ParticipationNotice className={className} />
      <Suspense fallback={null}>
        <StudentSelectionSummary config={config} selectionPromise={selectionPromise} />
      </Suspense>
      <Link to="/select-tags" className={styles.primaryBtn}>{t('dashboard.selectTagsButton')}</Link>
    </div>
  )
}

function StudentSchedule({ schedulePromise }: { schedulePromise: Promise<StudentScheduleEntry[]> }) {
  const { t } = useTranslation()
  const schedule = use(schedulePromise)

  // Nothing assigned yet.
  if (schedule.length === 0) {
    const actions = t('dashboard.studentConferenceActions', { returnObjects: true }) as string[]
    return (
      <div className={styles.paragraphs}>
        {actions.map((item, i) => <p key={i}>{item}</p>)}
      </div>
    )
  }

  return (
    <>
      <p className={styles.subtitle}>{t('dashboard.scheduleIntro')}</p>
      <h3 className={styles.sectionHeading}>{t('dashboard.scheduleTitle')}</h3>
      <ol className={styles.schedule}>
        {schedule.map(entry => (
          <li key={entry.start_time} className={styles.scheduleEntry}>
            <span className={styles.scheduleTime}>{entry.start_time}–{entry.end_time}</span>
            <div>
              <div className={styles.scheduleTopic}>
                {entry.topic}{' '}
                <span className={styles.schedulePriority}>
                  {entry.priority ? t('dashboard.schedulePriority', { priority: entry.priority }) : t('dashboard.scheduleNotChosen')}
                </span>
              </div>
              <div>{t('dashboard.scheduleRoom')}: {entry.room || t('dashboard.scheduleRoomOpen')}</div>
              <div>{entry.speakers.join(', ') || '—'}</div>
            </div>
          </li>
        ))}
      </ol>
    </>
  )
}

function StudentSelectionSummary({
  config,
  selectionPromise,
}: {
  config: AppConfig
  selectionPromise: Promise<StudentSelectionData>
}) {
  const { t } = useTranslation()
  const selection = use(selectionPromise)
  const count = selection.tag_ids.length
  const missing = MAX_TAG_SELECTIONS - count

  const startDate = config.selection_phase_start ? formatPhaseDate(config.selection_phase_start, false) : null
  const endDate = config.conference_phase_start ? formatPhaseDate(config.conference_phase_start, false) : null

  return (
    <>
      <p className={styles.subtitle}>
        {startDate && endDate
          ? <Trans i18nKey="dashboard.selectionPhaseInfo" values={{ startDate, endDate }} components={{ strong: <strong /> }} />
          : startDate
            ? <Trans i18nKey="dashboard.selectionPhaseInfoNoEnd" values={{ startDate }} components={{ strong: <strong /> }} />
            : t('dashboard.selectionPhaseInfoUnknown')}
      </p>
      <p className={styles.subtitle}>
        <Trans i18nKey="dashboard.selectionPhaseExplanation" components={{ strong: <strong /> }} />
      </p>
      <p className={styles.subtitle}>
        {count === 0 ? (
          t('dashboard.selectionNone')
        ) : missing <= 0 ? (
          <>
            {t('dashboard.selectionComplete', { max: MAX_TAG_SELECTIONS })}{' '}
            <span className={styles.checkMark} aria-hidden="true">✓</span>
          </>
        ) : missing === 1
          ? t('dashboard.selectionOneMissing', { count })
          : t('dashboard.selectionIncomplete', { count, missing })}
      </p>
    </>
  )
}

function ConsultantDashboard({ name }: { name: string }) {
  const { t } = useTranslation()
  const config = use(configPromise)
  const isConference = config.current_phase === 'conference'
  const [schedulePromise] = useState(fetchConsultantSchedule)

  return (
    <div className={styles.cardWide}>
      <h2 className={styles.greeting}>{t('dashboard.greetingConsultant', { name })}</h2>
      {isConference ? (
        <>
          <p className={styles.subtitle}>{t('dashboard.consultantPhaseConference')}</p>
          <ul className={styles.actionList}>
            {(t('dashboard.consultantConferenceActions', { returnObjects: true }) as string[])
              .map((item, i) => <li key={i}>{item}</li>)}
          </ul>
          <Suspense fallback={null}>
            <ConsultantSchedule schedulePromise={schedulePromise} />
          </Suspense>
        </>
      ) : (
        <p className={styles.subtitle}>{t('dashboard.consultantIntro')}</p>
      )}
      <Suspense fallback={<div style={{ padding: '2rem', textAlign: 'center' }}>…</div>}>
        <ConsultantSections config={config} sessionReadOnly={isConference} />
      </Suspense>
    </div>
  )
}

function ConsultantSchedule({ schedulePromise }: { schedulePromise: Promise<ConsultantScheduleEntry[]> }) {
  const { t } = useTranslation()
  const schedule = use(schedulePromise)

  if (schedule.length === 0) return null

  return (
    <>
      <h3 className={styles.sectionHeading}>{t('dashboard.scheduleTitle')}</h3>
      <ol className={styles.schedule}>
        {schedule.map(entry => (
          <li key={entry.start_time} className={styles.scheduleEntry}>
            <span className={styles.scheduleTime}>{entry.start_time}–{entry.end_time}</span>
            <div>
              <div className={styles.scheduleTopic}>{entry.topic}</div>
              <div>{t('dashboard.scheduleRoom')}: {entry.room || t('dashboard.scheduleRoomOpen')}</div>
              {entry.students.length === 0 ? (
                <div>{t('dashboard.scheduleNoStudents')}</div>
              ) : (
                <details>
                  <summary>{t('dashboard.scheduleStudents', { count: entry.students.filter(s => s.is_participating).length })}</summary>
                  <ul>
                    {entry.students.map((s, i) => (
                      <li key={i} style={s.is_participating ? undefined : { textDecoration: 'line-through' }}>
                        {[s.last_name, s.first_name].filter(Boolean).join(', ')}{s.class && ` (${s.class})`}
                      </li>
                    ))}
                  </ul>
                </details>
              )}
            </div>
          </li>
        ))}
      </ol>
    </>
  )
}

function ConsultantSections({ config, sessionReadOnly }: { config: AppConfig; sessionReadOnly: boolean }) {
  const { t } = useTranslation()
  const [sessionPromise] = useState(fetchConsultantSession)
  const [slotOptionsPromise] = useState(fetchSlotOptions)
  const [profilePromise] = useState(fetchConsultantProfile)
  const [seriesPromise] = useState(fetchSeries)
  const profileRef = useRef<FormHandle>(null)
  const sessionRef = useRef<FormHandle>(null)
  const [busy, setBusy] = useState(false)
  const [success, setSuccess] = useState(false)
  const [error, setError] = useState<string | null>(null)

  async function saveAll() {
    setBusy(true)
    setSuccess(false)
    setError(null)
    const results = await Promise.all([profileRef.current?.save(), sessionRef.current?.save()])
    const firstError = results.find(r => r)
    if (firstError) setError(firstError)
    else setSuccess(true)
    setBusy(false)
  }

  return (
    <>
      <h3 className={styles.sectionHeading}>{t('profile.title')}</h3>
      <Suspense fallback={<div style={{ padding: '2rem', textAlign: 'center' }}>…</div>}>
        <ProfileTabContent profilePromise={profilePromise} seriesPromise={seriesPromise} config={config} formRef={profileRef} />
      </Suspense>

      <h3 className={styles.sectionHeading}>{t('session.title')}</h3>
      <Suspense fallback={<div style={{ padding: '2rem', textAlign: 'center' }}>…</div>}>
        <SessionTabContent sessionPromise={sessionPromise} slotOptionsPromise={slotOptionsPromise} readOnly={sessionReadOnly} formRef={sessionRef} />
      </Suspense>

      <div className={styles.saveFooter}>
        <button type="button" className={styles.saveBtn} disabled={busy} onClick={saveAll}>
          {busy ? t('profile.saving') : t('profile.save')}
        </button>
        {success && <span className={styles.successMsg}>{t('dashboard.allSaved')}</span>}
        {error && <span className={styles.errorMsg}>{error}</span>}
      </div>
    </>
  )
}

function SessionTabContent({
  sessionPromise,
  slotOptionsPromise,
  readOnly,
  formRef,
}: {
  sessionPromise: ReturnType<typeof fetchConsultantSession>
  slotOptionsPromise: ReturnType<typeof fetchSlotOptions>
  readOnly: boolean
  formRef: Ref<FormHandle>
}) {
  const { t } = useTranslation()
  const initial = use(sessionPromise)
  const slotOptions = use(slotOptionsPromise)
  const slotGroups = buildSlotGroups(slotOptions, t)
  return readOnly
    ? <SessionReadOnly session={initial} slotGroups={slotGroups} />
    : <SessionForm initial={initial} slotGroups={slotGroups} hideFooter formRef={formRef} />
}

function ProfileTabContent({
  profilePromise,
  seriesPromise,
  config,
  formRef,
}: {
  profilePromise: ReturnType<typeof fetchConsultantProfile>
  seriesPromise: ReturnType<typeof fetchSeries>
  config: AppConfig
  formRef: Ref<FormHandle>
}) {
  const initial = use(profilePromise)
  const seriesOptions = use(seriesPromise)
  return <ProfileForm initial={initial} seriesOptions={seriesOptions} graduationYearRange={config.graduation_year_range} hideFooter formRef={formRef} />
}

function AdminDashboard({ name }: { name: string }) {
  const { t } = useTranslation()

  const navItems: { label: string; to: string }[] = [
    { label: t('admin.studentsOverview'), to: '/admin/students' },
    { label: t('admin.topicAssignment'), to: '/admin/topic-assignment' },
    { label: t('admin.consultantsOverview'), to: '/admin/consultants' },
    { label: t('admin.topicsOverview'), to: '/admin/topics' },
    { label: t('admin.scheduleOverview'), to: '/admin/schedule' },
    { label: t('admin.eventSection'), to: '/admin/event' },
    { label: t('admin.textsSection'), to: '/admin/texts' },
    { label: t('admin.settingsOverview'), to: '/admin/users' },
  ]

  return (
    <div className={styles.card}>
      <h2 className={styles.greeting}>{t('dashboard.greetingAdmin', { name })}</h2>
      <p className={styles.subtitle}>{t('dashboard.adminSubtitle')}</p>

      <div className={styles.adminNav}>
        {navItems.map(item => (
          <Link key={item.to} to={item.to} className={styles.adminNavCard}>
            {item.label}
          </Link>
        ))}
      </div>
    </div>
  )
}
