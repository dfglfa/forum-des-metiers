import client from './client'

export interface ConsultantScheduleEntry {
  start_time: string
  end_time: string
  topic: string
  room: string | null
  students: { first_name: string | null; last_name: string; class: string | null; is_participating: boolean }[]
}

export async function fetchConsultantSchedule(): Promise<ConsultantScheduleEntry[]> {
  const { data } = await client.get('/consultant/schedule')
  return data
}
