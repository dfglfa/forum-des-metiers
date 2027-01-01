import client from './client'
import type { User } from './auth'

export interface Tag {
  id: number
  name: string
  slug: string
}

export interface AdminTopic {
  id: number
  title: string
  description: string | null
  consultant_id: number
  tag_id: number | null
  consultant: Pick<User, 'id' | 'name' | 'email'>
  tag: Tag | null
  created_at: string
}

export interface AdminConsultantProfile {
  id: number
  first_name: string | null
  last_name: string | null
  phone: string | null
  graduation_year: number | null
  serie: string | null
  language: string | null
  linkedin_url: string | null
  career_path: string | null
  current_situation: string | null
  why_this_career: string | null
  profile_picture_url: string | null
  consent_poster: boolean
  consent_alumni_data: boolean
}

export interface AdminConsultantTopic {
  id: number
  title: string
  description: string | null
  selected_slots: string[]
  tag: Tag | null
}

export interface AdminConsultantDetail {
  id: number
  name: string
  email: string | null
  ldap_username: string | null
  is_participating: boolean
  consultant_profile: AdminConsultantProfile | null
  topics: AdminConsultantTopic[]
}

export interface AdminStudent extends User {
  /** Ordered by priority, most preferred first. */
  tag_preferences: { id: number; tag_id: number; tag: Tag }[]
  /** The topics the student attends; empty until they have been assigned. */
  assignments: { id: number; tag_id: number; tag: Tag; slot_option: { start_time: string; end_time: string } }[]
}

export async function assignTopics(): Promise<{ incomplete_count: number }> {
  const { data } = await client.post('/admin/students/assignments')
  return data
}

export async function assignRandomSelections(): Promise<void> {
  await client.post('/admin/students/random-selections')
}

export async function fetchAdminStudents(): Promise<AdminStudent[]> {
  const { data } = await client.get('/admin/students')
  return data
}

export interface StudentImportSkippedRow {
  username: string
  reason: string
}

export interface StudentImportResult {
  imported_count: number
  imported: string[]
  skipped: StudentImportSkippedRow[]
}

export async function importStudents(csv: File): Promise<StudentImportResult> {
  const form = new FormData()
  form.append('csv', csv)
  const { data } = await client.post('/admin/students/import', form, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
  return data
}

export interface AdminConsultantListItem extends User {
  topics: AdminConsultantTopic[]
}

export async function fetchAdminConsultants(): Promise<AdminConsultantListItem[]> {
  const { data } = await client.get('/admin/consultants')
  return data
}

export async function fetchAdminConsultantDetail(id: number): Promise<AdminConsultantDetail> {
  const { data } = await client.get(`/admin/consultants/${id}`)
  return data
}

export async function fetchAdminTopics(): Promise<AdminTopic[]> {
  const { data } = await client.get('/admin/topics')
  return data
}

export async function fetchAdminTags(): Promise<Tag[]> {
  const { data } = await client.get('/admin/tags')
  return data
}

export async function createTag(name: string): Promise<Tag> {
  const { data } = await client.post('/admin/tags', { name })
  return data
}

export async function updateTag(id: number, name: string): Promise<Tag> {
  const { data } = await client.put(`/admin/tags/${id}`, { name })
  return data
}

export async function deleteTag(id: number): Promise<void> {
  await client.delete(`/admin/tags/${id}`)
}

export async function updateTopicTag(topicId: number, tagId: number | null): Promise<AdminConsultantTopic> {
  const { data } = await client.post(`/admin/topics/${topicId}/tag`, { tag_id: tagId })
  return data
}

export async function setConsultantTag(consultantId: number, tagId: number): Promise<AdminConsultantTopic> {
  const { data } = await client.post(`/admin/consultants/${consultantId}/tag`, { tag_id: tagId })
  return data
}

export async function deleteStudent(id: number): Promise<void> {
  await client.delete(`/admin/students/${id}`)
}

export async function updateStudentParticipation(id: number, isParticipating: boolean): Promise<User> {
  const { data } = await client.post(`/admin/students/${id}/participation`, { is_participating: isParticipating })
  return data
}

export async function deleteConsultant(id: number): Promise<void> {
  await client.delete(`/admin/consultants/${id}`)
}

export async function updateConsultantParticipation(id: number, isParticipating: boolean): Promise<User> {
  const { data } = await client.post(`/admin/consultants/${id}/participation`, { is_participating: isParticipating })
  return data
}

async function downloadBlob(path: string, fallbackName: string): Promise<void> {
  const response = await client.get(path, { responseType: 'blob' })
  const disposition: string = response.headers['content-disposition'] ?? ''
  const filename = /filename="?([^";]+)"?/.exec(disposition)?.[1] ?? fallbackName
  const url = URL.createObjectURL(response.data)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  URL.revokeObjectURL(url)
}

/** Downloads the timetable of all students, sorted by class and name. */
export function downloadStudentSchedulePdf(): Promise<void> {
  return downloadBlob('/admin/students/schedule-pdf', 'schueler-zeitplan.pdf')
}

/** Downloads the speaker list as .xlsx (auth header required, so fetched as a blob). */
export function downloadConsultantsExport(): Promise<void> {
  return downloadBlob('/admin/consultants/export', 'referenten.xlsx')
}

/** Downloads all speaker profiles as one PDF, one A4 page per speaker. */
export function downloadSpeakerProfilesPdf(): Promise<void> {
  return downloadBlob('/admin/consultants/profiles-pdf', 'referenten-profile.pdf')
}

/** Downloads the printable handouts: two A4 pages per speaker (front and site map). */
export function downloadSpeakerHandoutsPdf(): Promise<void> {
  return downloadBlob('/admin/consultants/handouts-pdf', 'referenten-handouts.pdf')
}

export interface AdminScheduleSpeaker {
  id: number
  name: string
}

export interface AdminScheduleRow {
  id: number
  name: string
  room: string | null
  capacity: number
  /** Students who chose this topic, at any priority. */
  interested_count: number
  /** Assigned students per slot, in the order of AdminSchedule.slots. */
  student_counts: number[]
  /** Speakers per slot, in the order of AdminSchedule.slots. */
  speakers: AdminScheduleSpeaker[][]
}

export interface AdminSchedule {
  slots: { id: number; start_time: string; end_time: string }[]
  rows: AdminScheduleRow[]
  untagged: AdminScheduleSpeaker[]
}

export async function fetchAdminSchedule(): Promise<AdminSchedule> {
  const { data } = await client.get('/admin/schedule')
  return data
}

export async function updateScheduleRow(
  tagId: number,
  changes: { room?: string | null; capacity?: number },
): Promise<Pick<AdminScheduleRow, 'room' | 'capacity'>> {
  const { data } = await client.put(`/admin/schedule/${tagId}`, changes)
  return data
}
