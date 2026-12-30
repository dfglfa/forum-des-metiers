/** Taking part is voluntary for the Terminale classes (T1, T2, …). Mirrors User::participationIsVoluntary(). */
export function isVoluntaryClass(className: string | null | undefined): boolean {
  return !!className && className.toUpperCase().startsWith('T')
}
