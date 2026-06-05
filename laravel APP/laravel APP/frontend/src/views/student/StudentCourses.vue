<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../lib/api'

const router = useRouter()
const exams = ref([])
const loading = ref(true)

onMounted(async () => {
  try {
    const { data } = await api.get('/exams')
    exams.value = data.data || []
  } catch {
    exams.value = []
  } finally {
    loading.value = false
  }
})

function viewExam(id) {
  router.push(`/student/exams/${id}`)
}

function formatDate(dateStr) {
  if (!dateStr) return 'N/A'
  return new Date(dateStr).toLocaleString(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}

function getExamStatus(exam) {
  const now = new Date()
  const start = new Date(exam.start_time)
  const end = new Date(exam.end_time)
  
  if (now < start) return { label: 'Upcoming', class: 'status-upcoming' }
  if (now >= start && now <= end) return { label: 'Active', class: 'status-active' }
  return { label: 'Completed', class: 'status-completed' }
}
</script>

<template>
  <div>
    <h2 class="page-title">My Courses & Exams</h2>
    
    <div class="courses-toolbar">
      <p class="label">Course overview</p>
      <div class="filters">
        <button class="filter-btn active">All</button>
        <input type="text" class="search-input" placeholder="Search exams..." />
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <p>Loading exams...</p>
    </div>

    <div v-else-if="exams.length === 0" class="empty-state">
      <div class="empty-icon">▦</div>
      <p>No exams available at the moment.</p>
    </div>

    <div v-else class="exam-grid">
      <div v-for="exam in exams" :key="exam.id" class="exam-card">
        <div class="exam-header">
          <span class="exam-subject">{{ exam.course?.code || exam.subject || 'General' }}</span>
          <span :class="['exam-status', getExamStatus(exam).class]">{{ getExamStatus(exam).label }}</span>
        </div>
        <h3 class="exam-title">{{ exam.title }}</h3>
        <p class="exam-desc">{{ exam.description || 'No description provided.' }}</p>
        
        <div class="exam-meta">
          <div class="meta-item">
            <span class="meta-icon">🕒</span>
            <span>Duration: {{ exam.duration_minutes }} mins</span>
          </div>
          <div class="meta-item">
            <span class="meta-icon">📅</span>
            <span>Starts: {{ formatDate(exam.start_time) }}</span>
          </div>
          <div class="meta-item">
            <span class="meta-icon">⏳</span>
            <span>Ends: {{ formatDate(exam.end_time) }}</span>
          </div>
        </div>
        
        <button 
          @click="viewExam(exam.id)" 
          class="view-btn"
          :disabled="getExamStatus(exam).label !== 'Active'"
        >
          {{ 
            getExamStatus(exam).label === 'Completed' ? 'Closed' : 
            getExamStatus(exam).label === 'Upcoming' ? 'Not Started Yet' : 'Start Exam' 
          }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page-title {
  margin: 0 0 20px;
  font-size: 28px;
  font-weight: 700;
  color: #111827;
}

.courses-toolbar {
  background: #ffffff;
  padding: 16px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  margin-bottom: 24px;
}

.label {
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 600;
  color: #374151;
}

.filters {
  display: flex;
  gap: 12px;
}

.filter-btn {
  padding: 6px 16px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #ffffff;
  color: #374151;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
}

.filter-btn.active {
  background: #f3f4f6;
  border-color: #9ca3af;
}

.search-input {
  padding: 6px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  width: 250px;
}

.search-input:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 1px #3b82f6;
}

.loading-state, .empty-state {
  height: 200px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  color: #6b7280;
}

.spinner {
  width: 30px;
  height: 30px;
  border: 3px solid #e5e7eb;
  border-top-color: #3b82f6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 12px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-icon {
  font-size: 32px;
  margin-bottom: 12px;
  color: #d1d5db;
}

.exam-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 20px;
}

.exam-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  transition: transform 0.2s, box-shadow 0.2s;
}

.exam-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

.exam-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.exam-subject {
  font-size: 12px;
  font-weight: 600;
  color: #4f46e5;
  background: #e0e7ff;
  padding: 4px 8px;
  border-radius: 4px;
}

.exam-status {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 8px;
  border-radius: 12px;
}

.status-upcoming { background: #fef3c7; color: #d97706; }
.status-active { background: #dcfce7; color: #16a34a; }
.status-completed { background: #f3f4f6; color: #6b7280; }

.exam-title {
  margin: 0 0 8px;
  font-size: 18px;
  font-weight: 700;
  color: #111827;
}

.exam-desc {
  margin: 0 0 16px;
  font-size: 13px;
  color: #4b5563;
  line-height: 1.5;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  flex-grow: 1;
}

.exam-meta {
  background: #f9fafb;
  padding: 12px;
  border-radius: 6px;
  margin-bottom: 16px;
  display: grid;
  gap: 8px;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #374151;
  font-weight: 500;
}

.meta-icon {
  font-size: 14px;
}

.view-btn {
  width: 100%;
  padding: 10px;
  background: #2563eb;
  color: #ffffff;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.2s;
}

.view-btn:hover:not(:disabled) {
  background: #1d4ed8;
}

.view-btn:disabled {
  background: #9ca3af;
  cursor: not-allowed;
}
</style>
