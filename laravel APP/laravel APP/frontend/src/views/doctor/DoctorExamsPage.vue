<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDoctorStore } from '../../stores/doctor'

const router = useRouter()
const store = useDoctorStore()
const search = ref('')
onMounted(store.fetchExams)

const filtered = computed(() =>
  store.exams.filter((exam) => exam.title.toLowerCase().includes(search.value.toLowerCase()) || exam.course_code.toLowerCase().includes(search.value.toLowerCase())),
)

function onPublish(exam) {
  exam.status = 'Published'
}
</script>

<template>
  <div class="page">
    <div class="toolbar">
      <div>
        <h2>Exams Management</h2>
        <p>Create, publish and manage all course exams.</p>
      </div>
      <button class="primary-btn" @click="router.push('/doctor/exams/create')">Create Exam</button>
    </div>

    <input v-model="search" class="search-input" placeholder="Search exams..." />

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Exam Title</th><th>Course Code</th><th>Status</th><th>Start Date</th><th>End Date</th><th>Duration</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!filtered.length">
            <td colspan="7" class="empty">No exams available</td>
          </tr>
          <tr v-for="exam in filtered" :key="exam.id">
            <td>{{ exam.title }}</td>
            <td>{{ exam.course_code }}</td>
            <td><span class="status" :class="exam.status === 'Published' ? 'published' : 'draft'">{{ exam.status }}</span></td>
            <td>{{ exam.start_date }}</td>
            <td>{{ exam.end_date }}</td>
            <td>{{ exam.duration }} min</td>
            <td class="actions">
              <button @click="router.push(`/doctor/exams/${exam.id}/edit`)">Edit</button>
              <button @click="store.deleteExam(exam.id)">Delete</button>
              <button v-if="exam.status !== 'Published'" @click="onPublish(exam)">Publish</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 10px; }
.toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.toolbar h2 { margin: 0; font-size: 22px; }
.toolbar p { margin: 3px 0 0; color: #64748b; font-size: 12px; }
.primary-btn { border: none; background: #1e3a8a; color: #fff; border-radius: 6px; padding: 8px 12px; font-size: 13px; cursor: pointer; }
.search-input { width: 280px; max-width: 100%; height: 34px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px; }
.table-wrap { border: 1px solid #e2e8f0; border-radius: 6px; overflow: auto; background: #fff; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th, td { padding: 10px; border-bottom: 1px solid #eef2f7; text-align: left; white-space: nowrap; }
th { background: #f8fafc; font-size: 12px; color: #475569; }
.status { padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 700; }
.published { background: #dcfce7; color: #166534; }
.draft { background: #fef3c7; color: #92400e; }
.actions { display: flex; gap: 6px; }
.actions button { border: 1px solid #cbd5e1; background: #fff; border-radius: 5px; padding: 4px 8px; font-size: 12px; cursor: pointer; }
.empty { text-align: center; color: #64748b; }
</style>
