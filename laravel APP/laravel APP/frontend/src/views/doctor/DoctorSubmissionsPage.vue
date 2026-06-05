<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../../lib/api'

const selectedExam = ref('All')
const submissions = ref([])
const examsList = ref([])

const viewingSubmission = ref(null)
const gradeInput = ref('')
const isSaving = ref(false)

onMounted(async () => {
  try {
    const { data } = await api.get('/doctor/submissions')
    submissions.value = data.data || []
    
    // Extract unique exams for the filter
    const exams = new Map()
    submissions.value.forEach(sub => {
      if (sub.exam) exams.set(sub.exam.id, sub.exam.title)
    })
    examsList.value = Array.from(exams, ([id, title]) => ({ id, title }))
  } catch (error) {
    console.error('Failed to fetch submissions', error)
  }
})

const filteredSubmissions = computed(() => {
  if (selectedExam.value === 'All') return submissions.value
  return submissions.value.filter(s => s.exam_id === selectedExam.value)
})

function viewSubmission(sub) {
  viewingSubmission.value = sub
  gradeInput.value = sub.score !== null ? sub.score : ''
}

function closeView() {
  viewingSubmission.value = null
  gradeInput.value = ''
}

async function saveGrade() {
  if (!gradeInput.value && gradeInput.value !== 0) return alert('Please enter a grade.')
  isSaving.value = true
  try {
    const { data } = await api.post(`/doctor/submissions/${viewingSubmission.value.id}/grade`, {
      score: gradeInput.value
    })
    
    // Update local state
    const index = submissions.value.findIndex(s => s.id === viewingSubmission.value.id)
    if (index !== -1) {
      submissions.value[index].score = data.submission.score
      submissions.value[index].status = data.submission.status
    }
    
    alert('Grade saved successfully!')
    closeView()
  } catch (error) {
    alert('Failed to save grade: ' + (error.response?.data?.message || error.message))
  } finally {
    isSaving.value = false
  }
}
</script>

<template>
  <div class="page relative">
    <h2>Submissions</h2>
    <div class="filters">
      <select v-model="selectedExam">
        <option value="All">All Exams</option>
        <option v-for="ex in examsList" :key="ex.id" :value="ex.id">{{ ex.title }}</option>
      </select>
      <span>Filter by exam and grade answers manually.</span>
    </div>

    <div class="table-wrap mt-4">
      <table>
        <thead>
          <tr>
            <th class="p-3 text-left">Student Name</th>
            <th class="p-3 text-left">Exam</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-left">Score</th>
            <th class="p-3 text-left">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredSubmissions.length === 0">
            <td colspan="5" class="p-4 text-center text-gray-500">No submissions found.</td>
          </tr>
          <tr v-for="r in filteredSubmissions" :key="r.id">
            <td class="p-3">{{ r.student?.name || 'Unknown' }}</td>
            <td class="p-3">{{ r.exam?.title || 'Unknown Exam' }}</td>
            <td class="p-3">
              <span class="status-badge" :class="r.status">{{ r.status }}</span>
            </td>
            <td class="p-3 font-semibold">{{ r.score !== null ? `${r.score} / ${r.exam.total_marks}` : '-' }}</td>
            <td class="p-3">
              <button class="view-btn" @click="viewSubmission(r)">View & Grade</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal for Grading -->
    <div v-if="viewingSubmission" class="modal-overlay" @click.self="closeView">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Grade Submission: {{ viewingSubmission.student?.name }}</h3>
          <button @click="closeView" class="close-btn">✖</button>
        </div>
        
        <div class="modal-body">
          <div class="info-row">
            <strong>Exam:</strong> {{ viewingSubmission.exam?.title }} 
            (Total Marks: {{ viewingSubmission.exam?.total_marks }})
          </div>
          
          <div class="answer-section">
            <h4>Student's Written Answer</h4>
            <div class="answer-box">
              <p v-if="viewingSubmission.generic_answer_text" class="whitespace-pre-wrap">{{ viewingSubmission.generic_answer_text }}</p>
              <p v-else class="text-gray-400 italic">No text provided.</p>
            </div>
          </div>
          
          <div class="answer-section">
            <h4>Attached File</h4>
            <div v-if="viewingSubmission.generic_file_path" class="file-box">
              <span class="mr-3">📄 File Uploaded</span>
              <!-- We can use Storage::url logic or API to download -->
              <a :href="`http://localhost:8000/storage/${viewingSubmission.generic_file_path}`" target="_blank" class="download-link">Open File</a>
            </div>
            <div v-else class="text-gray-400 italic mt-2">No file attached.</div>
          </div>
          
          <hr class="my-4 border-gray-200" />
          
          <div class="grading-section">
            <label class="block font-bold mb-2">Assign Grade</label>
            <div class="flex items-center gap-3">
              <input type="number" v-model="gradeInput" class="input flex-1" placeholder="Enter score..." min="0" :max="viewingSubmission.exam?.total_marks" />
              <span class="text-gray-600">/ {{ viewingSubmission.exam?.total_marks }}</span>
            </div>
            <button @click="saveGrade" class="save-grade-btn mt-3" :disabled="isSaving">
              {{ isSaving ? 'Saving...' : 'Save Final Grade' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 10px; }
h2 { margin: 0; font-size: 22px; }
.filters { display: flex; align-items: center; gap: 8px; color: #64748b; font-size: 14px; }
select { height: 36px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 8px; background: #fff; }
.table-wrap { border: 1px solid #e2e8f0; border-radius: 8px; overflow: auto; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
table { width: 100%; border-collapse: collapse; font-size: 14px; }
th, td { padding: 12px 16px; border-bottom: 1px solid #eef2f7; text-align: left; }
th { background: #f8fafc; font-size: 13px; color: #475569; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.view-btn { border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s; }
.view-btn:hover { background: #dbeafe; }

.status-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; text-transform: capitalize; }
.status-badge.submitted { background: #fef9c3; color: #854d0e; }
.status-badge.graded { background: #dcfce7; color: #166534; }
.status-badge.pending { background: #f1f5f9; color: #475569; }

/* Modal Styles */
.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(15, 23, 42, 0.6); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
.modal-content { background: white; border-radius: 12px; width: 100%; max-width: 600px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; }
.modal-header { padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
.modal-header h3 { margin: 0; font-size: 18px; color: #0f172a; }
.close-btn { background: transparent; border: none; font-size: 20px; color: #64748b; cursor: pointer; }
.close-btn:hover { color: #0f172a; }

.modal-body { padding: 24px; overflow-y: auto; }
.info-row { font-size: 15px; color: #334155; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; }

.answer-section { margin-bottom: 24px; }
.answer-section h4 { margin: 0 0 10px 0; font-size: 15px; color: #0f172a; }
.answer-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; min-height: 100px; color: #1e293b; font-size: 14px; line-height: 1.6; }

.file-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 16px; display: flex; align-items: center; }
.download-link { background: #16a34a; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500; }
.download-link:hover { background: #15803d; }

.grading-section { background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; }
.input { border: 1px solid #cbd5e1; padding: 10px; border-radius: 6px; font-size: 15px; }
.save-grade-btn { width: 100%; background: #2563eb; color: white; border: none; padding: 12px; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.save-grade-btn:hover:not(:disabled) { background: #1d4ed8; }
.save-grade-btn:disabled { background: #94a3b8; cursor: not-allowed; }
</style>
