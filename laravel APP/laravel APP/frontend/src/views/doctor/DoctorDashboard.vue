<script setup>
import { onMounted, ref } from 'vue'
import api from '../../lib/api'

const exams = ref([])
const form = ref({
  course_id: 1, title: '', description: '', subject: '', duration_minutes: 60,
  start_time: '', end_time: '', total_marks: 100, instructions: '',
  randomize_questions: true, auto_grading: true, is_published: false,
})

async function loadExams() {
  const { data } = await api.get('/exams')
  exams.value = data.data
}

async function createExam() {
  await api.post('/exams', form.value)
  await loadExams()
}

onMounted(loadExams)
</script>

<template>
  <div class="p-6 bg-slate-100 min-h-screen">
    <h1 class="text-2xl font-bold mb-4">Doctor Dashboard</h1>
    <div class="grid lg:grid-cols-2 gap-6">
      <form class="bg-white p-4 rounded shadow space-y-3" @submit.prevent="createExam">
        <h2 class="font-semibold">Create Exam</h2>
        <input v-model="form.title" class="w-full border rounded p-2" placeholder="Exam title" required />
        <input v-model="form.start_time" type="datetime-local" class="w-full border rounded p-2" required />
        <input v-model="form.end_time" type="datetime-local" class="w-full border rounded p-2" required />
        <button class="bg-indigo-700 text-white rounded px-4 py-2">Save</button>
      </form>
      <div class="bg-white p-4 rounded shadow">
        <h2 class="font-semibold mb-3">My Exams</h2>
        <div v-for="exam in exams" :key="exam.id" class="border-b py-2">
          <p class="font-medium">{{ exam.title }}</p>
          <p class="text-sm text-gray-600">{{ exam.subject }}</p>
        </div>
      </div>
    </div>
  </div>
</template>
