<script setup>
import { onMounted } from 'vue'
import { useDoctorStore } from '../../stores/doctor'

const store = useDoctorStore()
onMounted(store.fetchExams)
</script>

<template>
  <div class="doctor-page">
    <section class="stats-grid">
      <article class="card"><p>Total Exams Created</p><h3>{{ store.analytics.totalExams }}</h3></article>
      <article class="card"><p>Active Exams</p><h3>{{ store.analytics.activeExams }}</h3></article>
      <article class="card"><p>Total Students Enrolled</p><h3>{{ store.analytics.totalStudents }}</h3></article>
      <article class="card"><p>Submissions Pending</p><h3>{{ store.analytics.pendingSubmissions }}</h3></article>
      <article class="card"><p>Average Score</p><h3>{{ store.analytics.averageScore }}%</h3></article>
      <article class="card"><p>Pass Rate</p><h3>{{ store.analytics.passRate }}%</h3></article>
    </section>

    <section class="charts-grid">
      <div class="panel">
        <h4>Exam performance (weekly)</h4>
        <div class="fake-line"></div>
      </div>
      <div class="panel">
        <h4>Student activity (monthly)</h4>
        <div class="bars">
          <span style="height: 38%"></span>
          <span style="height: 48%"></span>
          <span style="height: 45%"></span>
          <span style="height: 68%"></span>
          <span style="height: 82%"></span>
          <span style="height: 73%"></span>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.doctor-page {
  display: grid;
  gap: 14px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.card,
.panel {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 12px;
}

.card p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
}

.card h3 {
  margin: 8px 0 0;
  color: #0f172a;
  font-size: 24px;
}

.charts-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.panel h4 {
  margin: 0 0 10px;
  font-size: 14px;
}

.fake-line {
  height: 180px;
  border-radius: 4px;
  background:
    linear-gradient(170deg, transparent 46%, #213a8f 47%, #213a8f 49%, transparent 50%),
    linear-gradient(#f1f5f9 1px, transparent 1px);
  background-size: 100% 100%, 100% 28px;
  background-color: #f8fafc;
}

.bars {
  height: 180px;
  display: flex;
  align-items: end;
  gap: 8px;
  padding: 8px;
  border-radius: 4px;
  background: linear-gradient(#f1f5f9 1px, transparent 1px);
  background-size: 100% 28px;
  background-color: #f8fafc;
}

.bars span {
  flex: 1;
  background: #0f766e;
  border-radius: 3px 3px 0 0;
}

@media (max-width: 980px) {
  .stats-grid {
    grid-template-columns: 1fr 1fr;
  }

  .charts-grid {
    grid-template-columns: 1fr;
  }
}
</style>
