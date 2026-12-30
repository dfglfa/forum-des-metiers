import client from './client'

export interface StudentScheduleEntry {
  start_time: string
  end_time: string
  topic: string
  /** Which of the student's choices this is; null if they had not chosen it. */
  priority: number | null
  room: string | null
  speakers: string[]
  speaker_ids: number[]
}

export async function fetchStudentSchedule(): Promise<StudentScheduleEntry[]> {
  const { data } = await client.get('/student/schedule')
  return data
}
