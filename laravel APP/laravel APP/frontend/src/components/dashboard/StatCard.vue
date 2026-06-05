<script setup>
defineProps({
  title: String,
  value: [String, Number],
  delta: String,
})
</script>

<template>
  <article class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
    <p class="text-sm text-slate-500">{{ title }}</p>
    <p class="text-2xl font-bold mt-1 text-slate-900 dark:text-slate-100">{{ value }}</p>
    <p class="text-xs text-emerald-600 mt-2">{{ delta }}</p>
  </article>
</template>
