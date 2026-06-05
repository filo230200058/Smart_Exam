<script setup>
import { computed } from 'vue'
import { useAuthStore } from '../../stores/auth'

const auth = useAuthStore()
const studentName = computed(() => auth.user?.name || 'Student')
</script>

<template>
  <div>
    <section class="hero">
      <h1>Hi, {{ studentName }}! 👋</h1>
    </section>

    <section class="panel">
      <div class="panel-inner">
        <h2>General Instructions:</h2>
        <ul>
          <li>Phones, tablets, and smartwatches are not allowed.</li>
          <li>Exams will automatically start and close at the designated time, so plan your time wisely.</li>
          <li>Do not navigate away from the exam screen unless instructed.</li>
          <li>Read all questions carefully before answering.</li>
          <li>Ensure all required sections have been completed.</li>
          <li>Review your answers before submitting the exam.</li>
          <li>Submit the exam before the timer ends to avoid automatic submission.</li>
          <li>If technical issues occur, immediately inform the proctor.</li>
        </ul>
        <p class="goodluck">Best of luck on your exam! Stay focused and do your best!</p>
      </div>
    </section>
  </div>
</template>

<style scoped>
.hero h1 {
  margin: 0 0 16px;
  font-size: 32px;
  line-height: 1.2;
  font-weight: 700;
  color: #111827;
}

.panel {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  padding: 20px;
  margin-bottom: 20px;
  box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
}

.panel-inner {
  padding: 8px;
}

.panel-inner h2 {
  margin: 0 0 12px;
  color: #be123c;
  font-size: 16px;
  font-weight: 700;
}

.panel-inner ul {
  margin: 0;
  padding-left: 20px;
  font-size: 13px;
  line-height: 1.8;
  color: #374151;
  font-weight: 500;
}

.goodluck {
  margin: 16px 0 0;
  color: #be123c;
  font-size: 15px;
  font-weight: 700;
}
</style>
