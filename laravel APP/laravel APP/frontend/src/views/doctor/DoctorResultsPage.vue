<script setup>
import { ref, onMounted } from 'vue'
import api from '../../lib/api'

const submissions = ref([])
const isLoading = ref(true)

onMounted(async () => {
  try {
    const { data } = await api.get('/doctor/submissions')
    // Show submissions that have been graded
    submissions.value = (data.data || []).filter(sub => sub.status === 'graded')
  } catch (error) {
    console.error('Failed to fetch results', error)
  } finally {
    isLoading.value = false
  }
})
</script>

<template>
  <div class="page">
    <div class="toolbar">
      <h2>Results & Analytics</h2>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th class="p-3 text-left">Student</th>
            <th class="p-3 text-left">Exam</th>
            <th class="p-3 text-left">Grade</th>
            <th class="p-3 text-left">Score</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="4" class="p-4 text-center text-gray-500">Loading results...</td>
          </tr>
          <tr v-else-if="submissions.length === 0">
            <td colspan="4" class="p-4 text-center text-gray-500">No graded results found yet.</td>
          </tr>
          <tr v-for="row in submissions" :key="row.id">
            <td class="p-3">{{ row.student?.name || 'Unknown' }}</td>
            <td class="p-3">{{ row.exam?.title || 'Unknown Exam' }}</td>
            <td class="p-3">
              <span class="grade-badge">{{ row.grade?.letter_grade || '-' }}</span>
            </td>
            <td class="p-3 font-semibold">
              {{ row.score !== null ? `${row.score} / ${row.exam?.total_marks}` : '-' }}
              <span v-if="row.grade?.percentage !== undefined && row.grade?.percentage !== null" class="text-xs text-gray-400 ml-1">
                ({{ row.grade.percentage }}%)
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="panel">
      <h4>Performance Trend</h4>
      <div class="fake-line"></div>
    </div>
  </div>
</template>

<style scoped>
.page { display: grid; gap: 10px; }
.toolbar { display: flex; align-items: center; justify-content: space-between; }
h2 { margin: 0; font-size: 22px; }
.btns { display: flex; gap: 6px; }
.btns button { border: 1px solid #cbd5e1; background: #fff; border-radius: 5px; padding: 6px 10px; font-size: 12px; cursor: pointer; }
.table-wrap { border: 1px solid #e2e8f0; border-radius: 6px; overflow: auto; background: #fff; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th, td { padding: 10px; border-bottom: 1px solid #eef2f7; text-align: left; }
th { background: #f8fafc; font-size: 12px; color: #475569; }
.grade-badge { display: inline-block; padding: 2px 6px; background: #dcfce7; color: #166534; border-radius: 4px; font-weight: 600; }
.text-xs { font-size: 0.75rem; }
.text-gray-400 { color: #94a3b8; }
.ml-1 { margin-left: 0.25rem; }
.panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; }
.panel h4 { margin: 0 0 10px; font-size: 14px; }
.fake-line { height: 180px; border-radius: 4px; background:
  linear-gradient(168deg, transparent 42%, #213a8f 43%, #213a8f 45%, transparent 46%),
  linear-gradient(#f1f5f9 1px, transparent 1px);
  background-size: 100% 100%, 100% 28px;
  background-color: #f8fafc;
}
</style>
