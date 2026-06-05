<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../lib/api'
import { useAuthStore } from '../../stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const stats = ref({})

onMounted(async () => {
  const { data } = await api.get('/admin/stats')
  stats.value = data
})

async function logout() {
  await authStore.logout()
  router.push('/login')
}

function getIcon(key) {
  const icons = {
    users: '👥',
    students: '👨‍🎓',
    doctors: '👨‍⚕️',
    departments: '🏢',
    courses: '📚',
    exams: '📝',
    submissions: '📥'
  }
  return icons[key.toLowerCase()] || '📊'
}
</script>

<template>
  <div class="admin-container">
    <header class="admin-header">
      <div class="header-title">
        <h1>Admin Dashboard</h1>
        <p>System Overview & Real-time Statistics</p>
      </div>
      <button @click="logout" class="logout-btn">
        <span class="btn-text">Log Out</span>
        <span class="btn-icon">🚪</span>
      </button>
    </header>

    <div class="stats-grid">
      <div v-for="(value, key) in stats" :key="key" class="stat-card">
        <div class="stat-icon">{{ getIcon(key) }}</div>
        <div class="stat-info">
          <p class="stat-label">{{ key }}</p>
          <p class="stat-value">{{ value }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.admin-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  color: #f8fafc;
  padding: 2rem;
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
}

.admin-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 3rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  padding-bottom: 1.5rem;
}

.header-title h1 {
  font-size: 2.5rem;
  font-weight: 800;
  background: linear-gradient(to right, #38bdf8, #818cf8);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  margin-bottom: 0.25rem;
}

.header-title p {
  color: #94a3b8;
  font-size: 1rem;
}

.logout-btn {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  color: white;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 0.75rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.logout-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.4);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 1.5rem;
}

.stat-card {
  background: rgba(30, 41, 59, 0.7);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 1rem;
  padding: 1.5rem;
  display: flex;
  align-items: center;
  gap: 1.25rem;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.stat-card:hover {
  transform: translateY(-5px);
  background: rgba(30, 41, 59, 0.9);
  border-color: rgba(56, 189, 248, 0.4);
}

.stat-icon {
  width: 3.5rem;
  height: 3.5rem;
  background: rgba(56, 189, 248, 0.1);
  border-radius: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.75rem;
  color: #38bdf8;
}

.stat-info {
  display: flex;
  flex-direction: column;
}

.stat-label {
  color: #94a3b8;
  font-size: 0.875rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 0.25rem;
}

.stat-value {
  font-size: 1.75rem;
  font-weight: 700;
  color: #f8fafc;
}
</style>
