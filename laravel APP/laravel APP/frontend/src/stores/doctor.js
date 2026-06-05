import { defineStore } from 'pinia'
import api from '../lib/api'

const dummyExams = [
  { id: 1, title: 'Data Structures Midterm', course_code: 'CS201', status: 'Published', start_date: '2026-05-03 10:00', end_date: '2026-05-03 12:00', duration: 120 },
  { id: 2, title: 'Algorithms Quiz 2', course_code: 'CS305', status: 'Draft', start_date: '2026-05-08 09:00', end_date: '2026-05-08 10:00', duration: 60 },
]

export const useDoctorStore = defineStore('doctor', {
  state: () => ({
    loading: false,
    exams: [],
    analytics: {
      totalExams: 26,
      activeExams: 8,
      totalStudents: 480,
      pendingSubmissions: 31,
      averageScore: 82.3,
      passRate: 91.4,
    },
    submissions: [],
    students: [],
    results: [],
  }),
  actions: {
    async fetchExams() {
      this.loading = true
      try {
        const { data } = await api.get('/exams')
        this.exams = (data?.data || []).map((exam) => ({
          id: exam.id,
          title: exam.title,
          course_code: exam.course?.code || 'N/A',
          status: exam.is_published ? 'Published' : 'Draft',
          start_date: exam.start_time,
          end_date: exam.end_time,
          duration: exam.duration_minutes,
        }))
      } catch {
        this.exams = dummyExams
      } finally {
        this.loading = false
      }
    },
    async createExam(payload, config = {}) {
      await api.post('/exams', payload, config)
      await this.fetchExams()
    },
    async deleteExam(id) {
      this.exams = this.exams.filter((exam) => exam.id !== id)
    },
  },
})
