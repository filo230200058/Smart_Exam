<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'

const auth = useAuthStore()
const router = useRouter()

const studentName = computed(() => auth.user?.name || 'Student')
const avatarInitials = computed(() => {
  return studentName.value.substring(0, 2).toUpperCase()
})

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="student-page">
    <header class="topbar">
      <div class="left-side">
        <img src="/images/eslam.png" alt="University logo" class="site-logo" />
        <nav class="main-nav">
          <RouterLink to="/student" class="nav-link" exact-active-class="active">Home</RouterLink>
          <RouterLink to="/student/courses" class="nav-link" active-class="active">My courses</RouterLink>
        </nav>
      </div>
      <div class="right-side">
        <span class="icon">⌂</span>
        <span class="icon">▢</span>
        <div class="avatar">{{ avatarInitials }}</div>
        <button @click="handleLogout" class="logout-btn">Log out</button>
      </div>
    </header>

    <main class="content">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.student-page {
  min-height: 100vh;
  background: #f1f2f6;
  color: #1f2937;
  font-family: Arial, Helvetica, sans-serif;
}

.topbar {
  height: 48px;
  background: #ffffff;
  border-bottom: 1px solid #d9dce3;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
}

.left-side {
  display: flex;
  align-items: center;
  gap: 24px;
}

.site-logo {
  height: 34px;
  display: block;
}

.main-nav {
  display: flex;
  gap: 16px;
}

.nav-link {
  color: #4b5563;
  text-decoration: none;
  font-size: 13px;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 4px;
  transition: all 0.2s;
}

.nav-link:hover {
  background: #f3f4f6;
  color: #111827;
}

.nav-link.active {
  color: #1d4ed8;
  background: #eff6ff;
}

.right-side {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #6b7280;
}

.icon {
  font-size: 16px;
  cursor: pointer;
}

.avatar {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #e2e8f0;
  color: #334155;
  display: grid;
  place-items: center;
  font-size: 11px;
  font-weight: bold;
}

.logout-btn {
  background: transparent;
  border: 1px solid #dfe3ea;
  border-radius: 6px;
  padding: 4px 10px;
  font-size: 11px;
  font-weight: 600;
  color: #ef4444;
  cursor: pointer;
  transition: all 0.2s;
}

.logout-btn:hover {
  background: #fee2e2;
  border-color: #fca5a5;
}

.content {
  max-width: 900px;
  margin: 0 auto;
  padding: 24px 16px;
}
</style>
