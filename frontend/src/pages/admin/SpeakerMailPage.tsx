import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { fetchSpeakerMailRecipientCount, sendSpeakerMail } from '../../api/invite'
import type { SpeakerMailRecipients } from '../../api/invite'
import ConfirmDialog from '../../components/ConfirmDialog'
import TopBar from '../../components/TopBar'
import styles from './InviteSpeakerPage.module.css'
import listStyles from './AdminListPage.module.css'

export default function SpeakerMailPage() {
  const { t } = useTranslation()

  const [recipients, setRecipients] = useState<SpeakerMailRecipients>('all')
  const [subjectDe, setSubjectDe] = useState('')
  const [subjectFr, setSubjectFr] = useState('')
  const [bodyDe, setBodyDe] = useState('')
  const [bodyFr, setBodyFr] = useState('')
  const [recipientCount, setRecipientCount] = useState<number | null>(null)
  const [confirming, setConfirming] = useState(false)
  const [busy, setBusy] = useState(false)
  const [sentCount, setSentCount] = useState<number | null>(null)
  const [error, setError] = useState<string | null>(null)

  // Bumped after sending so the count is fetched again.
  const [countVersion, setCountVersion] = useState(0)

  useEffect(() => {
    // Ignore a late answer for the previously chosen group.
    let stale = false
    fetchSpeakerMailRecipientCount(recipients)
      .then(count => { if (!stale) setRecipientCount(count) })
      .catch(() => { if (!stale) setRecipientCount(null) })
    return () => { stale = true }
  }, [recipients, countVersion])

  function selectRecipients(value: SpeakerMailRecipients) {
    setRecipients(value)
    setRecipientCount(null)
    setSentCount(null)
  }

  async function handleSend() {
    setBusy(true)
    setError(null)
    setSentCount(null)
    try {
      const res = await sendSpeakerMail({ recipients, subject_de: subjectDe, subject_fr: subjectFr, body_de: bodyDe, body_fr: bodyFr })
      setSentCount(res.sent_count)
      setSubjectDe('')
      setSubjectFr('')
      setBodyDe('')
      setBodyFr('')
      setCountVersion(v => v + 1)
    } catch (err: unknown) {
      const anyErr = err as { response?: { data?: { errors?: Record<string, string[]>; message?: string } } }
      setError(
        anyErr?.response?.data?.errors
          ? Object.values(anyErr.response.data.errors).flat().join(' ')
          : anyErr?.response?.data?.message ?? t('admin.speakerMail.errorGeneric'),
      )
    } finally {
      setBusy(false)
      setConfirming(false)
    }
  }

  return (
    <div className={listStyles.page}>
      <TopBar backTo="/admin/consultants" backLabel={t('admin.consultantDetail.backToList')} />

      <main className={listStyles.main}>
        <h1 className={listStyles.title}>{t('admin.speakerMail.title')}</h1>

        <div className={styles.formCard}>
          <form
            onSubmit={e => {
              e.preventDefault()
              setConfirming(true)
            }}
            className={styles.form}
          >
            <label className={styles.field}>
              <span>{t('admin.speakerMail.fieldRecipients')}</span>
              <select value={recipients} onChange={e => selectRecipients(e.target.value as SpeakerMailRecipients)} disabled={busy}>
                <option value="all">{t('admin.speakerMail.recipientsAll')}</option>
                <option value="incomplete">{t('admin.speakerMail.recipientsIncomplete')}</option>
              </select>
              {recipients === 'incomplete' && (
                <span className={styles.hint}>{t('admin.speakerMail.recipientsIncompleteHint')}</span>
              )}
            </label>

            <label className={styles.field}>
              <span>{t('admin.speakerMail.fieldSubjectDe')}</span>
              <input type="text" value={subjectDe} onChange={e => setSubjectDe(e.target.value)} maxLength={200} required />
            </label>
            <label className={styles.field}>
              <span>{t('admin.speakerMail.fieldBodyDe')}</span>
              <textarea value={bodyDe} onChange={e => setBodyDe(e.target.value)} rows={8} required className={styles.textarea} />
            </label>

            <label className={styles.field}>
              <span>{t('admin.speakerMail.fieldSubjectFr')}</span>
              <input type="text" value={subjectFr} onChange={e => setSubjectFr(e.target.value)} maxLength={200} required />
            </label>
            <label className={styles.field}>
              <span>{t('admin.speakerMail.fieldBodyFr')}</span>
              <textarea value={bodyFr} onChange={e => setBodyFr(e.target.value)} rows={8} required className={styles.textarea} />
              <span className={styles.hint}>{t('admin.speakerMail.hint')}</span>
            </label>

            {error && <p className={styles.error}>{error}</p>}
            {sentCount !== null && <p className={styles.success}>{t('admin.speakerMail.success', { count: sentCount })}</p>}

            <button type="submit" className={styles.submit} disabled={busy || recipientCount === 0}>
              {busy
                ? t('admin.speakerMail.submitting')
                : recipientCount === null
                  ? t('admin.speakerMail.submit')
                  : t('admin.speakerMail.submitWithCount', { count: recipientCount })}
            </button>
          </form>
        </div>
      </main>

      {confirming && (
        <ConfirmDialog
          title={t(recipients === 'incomplete' ? 'admin.speakerMail.confirmTitleIncomplete' : 'admin.speakerMail.confirmTitle')}
          description={t(recipients === 'incomplete' ? 'admin.speakerMail.confirmDescIncomplete' : 'admin.speakerMail.confirmDesc')}
          cancelLabel={t('admin.speakerMail.cancel')}
          confirmLabel={t('admin.speakerMail.confirmButton')}
          busy={busy}
          onCancel={() => setConfirming(false)}
          onConfirm={handleSend}
        />
      )}
    </div>
  )
}
