<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const loading = ref(false)
const error = ref('')
const form = reactive({ login: '', password: '', remember: true })

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.login(form)
    router.push(`/${auth.user.role.slug}`)
  } catch (e) {
    error.value = e.message || 'Login failed'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <form class="login-card" @submit.prevent="submit">
      <div class="logo-wrap">
        <img src="/images/eslam.png" alt="University Logo" class="logo-img" />
      </div>

      <p v-if="error" class="error-text">{{ error }}</p>

      <div class="field-group">
        <input v-model="form.login" class="login-input" type="text" placeholder="Email or Username" required />
        <input v-model="form.password" class="login-input" type="password" placeholder="Password" required />
      </div>

      <button :disabled="loading" class="login-btn" type="submit">
        {{ loading ? 'Logging in...' : 'Log in' }}
      </button>

      <div class="lost-wrap">
        <button type="button" class="lost-btn">Lost password?</button>
      </div>

      <div class="cookie-wrap">
        <span class="cookie-dot" />
        <span>Cookies notice</span>
      </div>

      <div class="register-wrap">
        <span>No account?</span>
        <RouterLink to="/register" class="register-link">Register as student</RouterLink>
      </div>
    </form>
  </div>
</template>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  box-sizing: border-box;
  background-image: url('/images/OTH07541-scaled.jpg');
  background-size: cover;
  background-position: center center;
  background-repeat: no-repeat;
}

.login-card {
  width: 100%;
  max-width: 620px;
  padding: 18px 22px 16px;
  border: 1px solid #d8d8de;
  border-radius: 4px;
  background: rgba(247, 247, 249, 0.96);
  box-shadow: 0 10px 22px rgba(0, 0, 0, 0.16);
}

.logo-wrap {
  display: flex;
  justify-content: center;
  margin-bottom: 8px;
}

.logo-img {
  width: 305px;
  max-width: 100%;
  object-fit: contain;
  display: block;
}

.error-text {
  margin: 0 0 6px;
  color: #dc2626;
  font-size: 12px;
}

.field-group {
  display: grid;
  gap: 10px;
}

.login-input {
  width: 100%;
  height: 30px;
  border: 1px solid #b4b7bf;
  border-radius: 5px;
  background: #ffffff;
  color: #474b56;
  padding: 0 10px;
  font-size: 11px;
  box-sizing: border-box;
}

.login-input::placeholder {
  color: #8f93a0;
}

.login-input:focus {
  outline: none;
  border-color: #59489d;
  box-shadow: 0 0 0 1px #59489d;
}

.login-btn {
  width: 100%;
  height: 30px;
  margin-top: 12px;
  border: none;
  border-radius: 6px;
  background: #59489d;
  color: #ffffff;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.login-btn:hover {
  background: #4f408f;
}

.login-btn:disabled {
  opacity: 0.8;
  cursor: not-allowed;
}

.lost-wrap {
  margin-top: 8px;
  text-align: center;
}

.lost-btn {
  border: none;
  background: transparent;
  color: #8b8f99;
  font-size: 10.5px;
  cursor: pointer;
}

.cookie-wrap {
  margin-top: 10px;
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 4px;
  color: #858996;
  font-size: 10.5px;
}

.cookie-dot {
  width: 7px;
  height: 7px;
  display: inline-block;
  background: #59489d;
  border-radius: 50%;
}

.register-wrap {
  margin-top: 8px;
  display: flex;
  justify-content: center;
  gap: 6px;
  font-size: 11px;
  color: #858996;
}

.register-link {
  color: #59489d;
  text-decoration: none;
  font-weight: 600;
}

.register-link:hover {
  text-decoration: underline;
}
</style>
