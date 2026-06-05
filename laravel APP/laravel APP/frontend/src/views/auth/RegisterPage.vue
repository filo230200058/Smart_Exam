<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const loading = ref(false)
const error = ref('')

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.register(form, { autoLogin: false })
    router.push('/login')
  } catch (e) {
    error.value = e.message || 'Registration failed'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="register-page">
    <form class="register-card" @submit.prevent="submit">
      <div class="logo-wrap">
        <img src="/images/eslam.png" alt="University Logo" class="logo-img" />
      </div>

      <p v-if="error" class="error-text">{{ error }}</p>

      <div class="field-group">
        <input v-model="form.name" class="register-input" type="text" placeholder="Full name" required />
        <input v-model="form.email" class="register-input" type="email" placeholder="University email" required />
        <input v-model="form.password" class="register-input" type="password" placeholder="Password (min 8 chars)" required />
        <input v-model="form.password_confirmation" class="register-input" type="password" placeholder="Confirm password" required />
      </div>

      <button :disabled="loading" class="register-btn" type="submit">
        {{ loading ? 'Creating account...' : 'Create account' }}
      </button>

      <div class="login-wrap">
        <span>Account created? go to</span>
        <RouterLink to="/login" class="login-link">Log in</RouterLink>
      </div>
    </form>
  </div>
</template>

<style scoped>
.register-page {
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

.register-card {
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

.register-input {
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

.register-input::placeholder {
  color: #8f93a0;
}

.register-input:focus {
  outline: none;
  border-color: #59489d;
  box-shadow: 0 0 0 1px #59489d;
}

.register-btn {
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

.register-btn:hover {
  background: #4f408f;
}

.register-btn:disabled {
  opacity: 0.8;
  cursor: not-allowed;
}

.login-wrap {
  margin-top: 10px;
  display: flex;
  justify-content: center;
  gap: 6px;
  color: #858996;
  font-size: 11px;
}

.login-link {
  color: #59489d;
  text-decoration: none;
  font-weight: 600;
}

.login-link:hover {
  text-decoration: underline;
}
</style>
