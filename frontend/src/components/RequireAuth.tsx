import { Navigate } from 'react-router-dom'
import { useAuth } from '../contexts/AuthContext'
import type { JSX } from 'react/jsx-runtime'

export default function RequireAuth({ children, allowGuest = false }: { children: JSX.Element; allowGuest?: boolean }) {
  const { user } = useAuth()
  if (!user) return <Navigate to="/login" replace />
  // The guest only ever gets to see the speaker directory.
  if (user.role === 'guest' && !allowGuest) return <Navigate to="/consultants" replace />
  return children
}
