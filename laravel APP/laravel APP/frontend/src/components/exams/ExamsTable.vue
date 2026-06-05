<script setup>
import ExamStatusBadge from './ExamStatusBadge.vue'

defineProps({
  exams: { type: Array, default: () => [] },
})

const emit = defineEmits(['edit', 'delete', 'publish'])
</script>

<template>
  <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 overflow-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600">
        <tr>
          <th class="text-left p-3">Exam Title</th>
          <th class="text-left p-3">Course Code</th>
          <th class="text-left p-3">Status</th>
          <th class="text-left p-3">Start Date</th>
          <th class="text-left p-3">End Date</th>
          <th class="text-left p-3">Duration</th>
          <th class="text-left p-3">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="!exams.length">
          <td class="p-6 text-center text-slate-500" colspan="7">No exams yet.</td>
        </tr>
        <tr v-for="exam in exams" :key="exam.id" class="border-t border-slate-200 dark:border-slate-700">
          <td class="p-3 font-medium">{{ exam.title }}</td>
          <td class="p-3">{{ exam.course_code }}</td>
          <td class="p-3"><ExamStatusBadge :status="exam.status" /></td>
          <td class="p-3">{{ exam.start_date }}</td>
          <td class="p-3">{{ exam.end_date }}</td>
          <td class="p-3">{{ exam.duration }} min</td>
          <td class="p-3">
            <div class="flex gap-2">
              <button class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800" @click="emit('edit', exam)">Edit</button>
              <button class="px-2 py-1 rounded bg-red-50 text-red-700" @click="emit('delete', exam)">Delete</button>
              <button v-if="exam.status !== 'Published'" class="px-2 py-1 rounded bg-emerald-50 text-emerald-700" @click="emit('publish', exam)">Publish</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
