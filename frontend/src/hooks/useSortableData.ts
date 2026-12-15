import { useMemo, useState } from 'react'
import { useSearchParams } from 'react-router-dom'

export type SortDirection = 'asc' | 'desc'

type Accessor<T> = (item: T) => string | number | null

export function useSortableData<T, K extends string>(items: T[], accessors: Record<K, Accessor<T>>, options: { syncWithUrl?: boolean } = {}) {
  const syncWithUrl = options.syncWithUrl ?? false
  const [searchParams, setSearchParams] = useSearchParams()
  const [localKey, setLocalKey] = useState<K | null>(null)
  const [localDirection, setLocalDirection] = useState<SortDirection>('asc')

  const urlKey = searchParams.get('sort')
  const sortKey: K | null = syncWithUrl
    ? (urlKey && Object.hasOwn(accessors, urlKey) ? (urlKey as K) : null)
    : localKey
  const direction: SortDirection = syncWithUrl
    ? (searchParams.get('dir') === 'desc' ? 'desc' : 'asc')
    : localDirection

  const sorted = useMemo(() => {
    if (!sortKey) return items
    const accessor = accessors[sortKey]
    const copy = [...items]
    copy.sort((a, b) => {
      const av = accessor(a)
      const bv = accessor(b)
      if (av == null && bv == null) return 0
      if (av == null) return 1
      if (bv == null) return -1
      const cmp = typeof av === 'number' && typeof bv === 'number'
        ? av - bv
        : String(av).localeCompare(String(bv))
      return direction === 'asc' ? cmp : -cmp
    })
    return copy
  }, [items, sortKey, direction, accessors])

  function requestSort(key: K) {
    const nextDirection: SortDirection = sortKey === key && direction === 'asc' ? 'desc' : 'asc'
    if (syncWithUrl) {
      setSearchParams(prev => {
        const next = new URLSearchParams(prev)
        next.set('sort', key)
        next.set('dir', nextDirection)
        return next
      }, { replace: true })
    } else {
      setLocalKey(key)
      setLocalDirection(nextDirection)
    }
  }

  return { sorted, sortKey, direction, requestSort }
}
