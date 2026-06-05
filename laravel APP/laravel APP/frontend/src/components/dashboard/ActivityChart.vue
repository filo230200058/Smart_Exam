<script setup>
import VueApexCharts from 'vue3-apexcharts'

const series = [{ name: 'Students', data: [40, 52, 49, 70, 91, 78] }]
const options = {
  chart: { toolbar: { show: false } },
  plotOptions: { bar: { borderRadius: 8, columnWidth: '45%' } },
  colors: ['#0f766e'],
  xaxis: { categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'] },
  grid: { borderColor: '#e2e8f0' },
}
</script>

<template>
  <section class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
    <h3 class="font-semibold mb-4">Student Activity</h3>
    <VueApexCharts type="bar" height="280" :options="options" :series="series" />
  </section>
</template>
