<script setup>
import { computed, ref, onMounted } from 'vue'
import api from '../../lib/api'

const query = ref('')
const students = ref([])
const isLoading = ref(true)

// Modals State
const showPerformanceModal = ref(false)
const selectedStudent = ref(null)

onMounted(async () => {
  await fetchStudents()
})

async function fetchStudents() {
  isLoading.value = true
  try {
    const { data } = await api.get('/doctor/students')
    students.value = data.data || []
  } catch (error) {
    console.error('Failed to fetch students', error)
  } finally {
    isLoading.value = false
  }
}

const filtered = computed(() => {
  return students.value.filter((s) => {
    const nameMatch = s.name?.toLowerCase().includes(query.value.toLowerCase())
    const courseMatch = s.course?.toLowerCase().includes(query.value.toLowerCase())
    return nameMatch || courseMatch
  })
})

// View Performance Action
function openPerformanceModal(student) {
  selectedStudent.value = student
  showPerformanceModal.value = true
}

function closePerformanceModal() {
  showPerformanceModal.value = false
  selectedStudent.value = null
}
</script>

<template>
  <div class="page">
    <h2>Students Management</h2>
    <input v-model="query" class="search" placeholder="Search students..." />
    
    <div v-if="isLoading" class="p-4 text-center text-gray-500">
      Loading students...
    </div>
    <div v-else-if="filtered.length === 0" class="p-4 text-center text-gray-500">
      No students found.
    </div>
    <div v-else class="students-grid">
      <article v-for="student in filtered" :key="student.id" class="student-card">
        <div class="avatar-wrap">
          <div class="initials">{{ student.name.charAt(0) }}</div>
        </div>
        <p class="name">{{ student.name }}</p>
        <p class="email">{{ student.email }}</p>
        <p class="meta">Course/Dept: <span class="badge-dept">{{ student.course || 'None' }}</span></p>
        <p class="meta">Avg score: <strong>{{ student.avg > 0 ? `${student.avg}%` : 'No grades' }}</strong></p>
        
        <div class="btns">
          <button @click="openPerformanceModal(student)" class="btn-perf">View Performance</button>
        </div>
      </article>
    </div>

    <!-- Performance Modal -->
    <div v-if="showPerformanceModal" class="modal-overlay" @click.self="closePerformanceModal">
      <div class="modal-content performance-modal">
        <div class="modal-header">
          <h3>Academic Performance: {{ selectedStudent?.name }}</h3>
          <button @click="closePerformanceModal" class="close-btn">✖</button>
        </div>
        <div class="modal-body">
          <div class="perf-header">
            <div>
              <p class="perf-email"><strong>Email:</strong> {{ selectedStudent?.email }}</p>
              <p class="perf-email"><strong>Department:</strong> {{ selectedStudent?.course }}</p>
            </div>
            <div class="avg-badge">
              <span class="lbl">Average</span>
              <span class="val">{{ selectedStudent?.avg > 0 ? `${selectedStudent?.avg}%` : 'N/A' }}</span>
            </div>
          </div>

          <hr class="my-4 border-gray-200" />

          <h4>Exams Taken & Grades</h4>
          <div class="table-wrap mt-2">
            <table>
              <thead>
                <tr>
                  <th class="p-2 text-left">Exam</th>
                  <th class="p-2 text-left">Status</th>
                  <th class="p-2 text-left">Score</th>
                  <th class="p-2 text-left">Grade</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!selectedStudent?.submissions || selectedStudent.submissions.length === 0">
                  <td colspan="4" class="p-4 text-center text-gray-400 italic">No exams taken yet.</td>
                </tr>
                <tr v-for="sub in selectedStudent?.submissions" :key="sub.id">
                  <td class="p-2 font-medium">{{ sub.exam?.title }}</td>
                  <td class="p-2">
                    <span class="status-badge" :class="sub.status">{{ sub.status }}</span>
                  </td>
                  <td class="p-2 font-semibold">
                    {{ sub.grade?.score !== undefined ? `${sub.grade.score} / ${sub.grade.max_score}` : '-' }}
                  </td>
                  <td class="p-2">
                    <span class="grade-badge" v-if="sub.grade?.letter_grade">{{ sub.grade.letter_grade }}</span>
                    <span v-else>-</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 10px; }
h2 { margin: 0; font-size: 22px; }
.search { width: 280px; max-width: 100%; height: 34px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px; }
.students-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
.student-card { border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; padding: 16px; display: flex; flex-direction: column; align-items: center; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }

.avatar-wrap { width: 48px; height: 48px; border-radius: 50%; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; }
.initials { font-size: 18px; font-weight: 700; }

.name { margin: 0; font-size: 15px; font-weight: 700; color: #0f172a; }
.email { font-size: 12px; color: #64748b; margin: 2px 0 8px; }

.meta { margin: 4px 0 0; font-size: 13px; color: #475569; }
.badge-dept { display: inline-block; padding: 2px 6px; background: #f1f5f9; color: #475569; border-radius: 4px; font-weight: 600; font-size: 11px; }

.btns { margin-top: 16px; display: flex; gap: 8px; width: 100%; }
.btns button { flex: 1; height: 32px; border-radius: 6px; font-size: 12px; font-weight: 500; cursor: pointer; transition: all 0.2s; }
.btn-perf { border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; }
.btn-perf:hover { background: #dbeafe; }

/* Modal Styles */
.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(15, 23, 42, 0.6); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
.modal-content { background: white; border-radius: 12px; width: 100%; max-width: 500px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; }
.performance-modal { max-width: 600px; }

.modal-header { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
.modal-header h3 { margin: 0; font-size: 16px; color: #0f172a; }
.close-btn { background: transparent; border: none; font-size: 18px; color: #64748b; cursor: pointer; }
.close-btn:hover { color: #0f172a; }

.modal-body { padding: 20px; overflow-y: auto; }
.perf-header { display: flex; justify-content: space-between; align-items: center; }
.perf-email { font-size: 14px; color: #334155; margin: 4px 0; }
.avg-badge { display: flex; flex-direction: column; align-items: center; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 8px 16px; border-radius: 8px; }
.avg-badge .lbl { font-size: 11px; color: #166534; font-weight: 600; text-transform: uppercase; }
.avg-badge .val { font-size: 20px; font-weight: 700; color: #166534; }

.table-wrap { border: 1px solid #e2e8f0; border-radius: 8px; overflow: auto; background: #fff; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th, td { padding: 10px 12px; border-bottom: 1px solid #eef2f7; text-align: left; }
th { background: #f8fafc; font-size: 11px; color: #475569; font-weight: 600; text-transform: uppercase; }

.status-badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 600; text-transform: capitalize; }
.status-badge.submitted { background: #fef9c3; color: #854d0e; }
.status-badge.graded { background: #dcfce7; color: #166534; }
.status-badge.in_progress { background: #eff6ff; color: #1d4ed8; }

.grade-badge { display: inline-block; padding: 2px 6px; background: #f1f5f9; color: #475569; border-radius: 4px; font-weight: 600; }

.p-4 { padding: 1rem; }
.text-center { text-align: center; }
.text-gray-500 { color: #64748b; }
.text-gray-400 { color: #94a3b8; }
.italic { font-style: italic; }

@media (max-width: 980px) { .students-grid { grid-template-columns: 1fr 1fr; } }
@media (max-width: 680px) { .students-grid { grid-template-columns: 1fr; } }
</style>
