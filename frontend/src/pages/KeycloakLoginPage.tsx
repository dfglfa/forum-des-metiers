import { useEffect, useRef } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { fetchKeycloakToken } from '../api/auth'
import { useAuth } from '../contexts/AuthContext'
import styles from './LoginPage.module.css'

const ERROR_KEYS: Record<string, string> = {
  no_access: 'keycloak.noAccess',
  unavailable: 'keycloak.unavailable',
  failed: 'keycloak.failed',
}

/** Entry point for students with a Keycloak session: visiting /keycloak logs them in. */
export default function KeycloakLoginPage() {
  const { t } = useTranslation()
  const [searchParams, setSearchParams] = useSearchParams()
  const { setAuth } = useAuth()
  const navigate = useNavigate()
  const started = useRef(false)

  const error = searchParams.get('error')
  const done = searchParams.has('done')

  useEffect(() => {
    // The token can be fetched only once, so guard against effects running twice.
    if (error || started.current) return
    started.current = true

    if (!done) {
      window.location.replace('/api/auth/keycloak/redirect')
      return
    }
    fetchKeycloakToken()
      .then(result => {
        setAuth(result.token, result.user)
        navigate('/dashboard', { replace: true })
      })
      .catch(() => setSearchParams({ error: 'failed' }, { replace: true }))
  }, [error, done, setAuth, navigate, setSearchParams])

  return (
    <div className={styles.page}>
      <div className={styles.card}>
        {error ? (
          <>
            <p className={styles.error}>{t(ERROR_KEYS[error] ?? ERROR_KEYS.failed)}</p>
            <Link to="/login" className={styles.switchModeLink}>{t('keycloak.toLogin')}</Link>
          </>
        ) : (
          <p className={styles.subtitle}>{t('keycloak.signingIn')}</p>
        )}
      </div>
    </div>
  )
}
