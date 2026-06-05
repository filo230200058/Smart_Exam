<script setup>
import VueApexCharts from 'vue3-apexcharts'

const series = [{ name: 'Average Score', data: [74, 78, 82, 80, 85, 88, 86] }]
const options = {
  chart: { toolbar: { show: false } },
  stroke: { curve: 'smooth', width: 3 },
  colors: ['#1e3a8a'],
  xaxis: { categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] },
  grid: { borderColor: '#e2e8f0' },
}
</script>

<template>
  <section class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
    <h3 class="font-semibold mb-4">Exam Performance</h3>
    <VueApexCharts type="line" height="280" :options="options" :series="series" />
  </section>
</template>
