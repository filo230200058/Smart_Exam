<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}

const pageTitle = computed(() => {
  const map = {
    '/doctor': 'Doctor Dashboard',
    '/doctor/exams': 'Exams Management',
    '/doctor/exams/create': 'Create Exam',
    '/doctor/submissions': 'Submissions',
    '/doctor/students': 'Students Management',
    '/doctor/results': 'Results & Analytics',
  }
  return map[route.path] || 'Doctor Panel'
})
</script>

<template>
  <div class="doctor-shell">
    <aside class="doctor-sidebar">
      <div class="logo-box">
        <img src="/images/eslam.png" alt="University logo" />
      </div>
      <nav>
        <RouterLink to="/doctor" class="nav-link">Dashboard</RouterLink>
        <RouterLink to="/doctor/exams" class="nav-link">Exams</RouterLink>
        <RouterLink to="/doctor/submissions" class="nav-link">Submissions</RouterLink>
        <RouterLink to="/doctor/students" class="nav-link">Students</RouterLink>
        <RouterLink to="/doctor/results" class="nav-link">Results & Analytics</RouterLink>
        <RouterLink to="/doctor/alerts" class="nav-link alerts-link">
          AI Alerts <span class="alert-badge">New</span>
        </RouterLink>
      </nav>
    </aside>

    <section class="doctor-main">
      <header class="topbar">
        <div>
          <p class="crumb">University / Instructor Panel</p>
          <h1>{{ pageTitle }}</h1>
        </div>
        <div class="profile">
          <span class="dot"></span>
          <div class="avatar">{{ (auth.user?.name || 'DR').slice(0, 2).toUpperCase() }}</div>
          <button @click="handleLogout" class="logout-btn">Log out</button>
        </div>
      </header>

      <main class="doctor-content">
        <RouterView />
      </main>
    </section>
  </div>
</template>

<style scoped>
.doctor-shell {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 220px 1fr;
  background: #f1f2f6;
  color: #1f2937;
  font-family: Arial, Helvetica, sans-serif;
}

.doctor-sidebar {
  background: #ffffff;
  border-right: 1px solid #dfe3ea;
  padding: 10px;
}

.logo-box {
  border-bottom: 1px solid #eceff5;
  padding-bottom: 8px;
  margin-bottom: 10px;
}

.logo-box img {
  width: 140px;
  display: block;
}

.doctor-sidebar nav {
  display: grid;
  gap: 4px;
}

.nav-link {
  text-decoration: none;
  color: #334155;
  font-size: 13px;
  padding: 8px 10px;
  border-radius: 6px;
}

.nav-link.router-link-active {
  background: #e8eefb;
  color: #1f3a8a;
  font-weight: 700;
}

.nav-link:hover {
  background: #f3f4f8;
}

.alerts-link {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.alert-badge {
  background: #ef4444;
  color: white;
  font-size: 10px;
  font-weight: bold;
  padding: 2px 6px;
  border-radius: 10px;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
  70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
  100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

.doctor-main {
  min-width: 0;
}

.topbar {
  height: 56px;
  background: #ffffff;
  border-bottom: 1px solid #dfe3ea;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
}

.crumb {
  margin: 0;
  font-size: 11px;
  color: #64748b;
}

.topbar h1 {
  margin: 1px 0 0;
  font-size: 17px;
}

.profile {
  display: flex;
  align-items: center;
  gap: 10px;
}

.dot {
  width: 8px;
  height: 8px;
  background: #10b981;
  border-radius: 50%;
}

.avatar {
  width: 29px;
  height: 29px;
  border-radius: 50%;
  background: #e2e8f0;
  display: grid;
  place-items: center;
  font-size: 11px;
  font-weight: 700;
}

.logout-btn {
  background: transparent;
  border: 1px solid #dfe3ea;
  border-radius: 6px;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 600;
  color: #ef4444;
  cursor: pointer;
  transition: all 0.2s;
}

.logout-btn:hover {
  background: #fee2e2;
  border-color: #fca5a5;
}

.doctor-content {
  padding: 16px;
}

@media (max-width: 980px) {
  .doctor-shell {
    grid-template-columns: 1fr;
  }

  .doctor-sidebar {
    border-right: none;
    border-bottom: 1px solid #dfe3ea;
  }
}
</style>
