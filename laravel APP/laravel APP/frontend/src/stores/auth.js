import { defineStore } from 'pinia'
import api from '../lib/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({ user: null, token: localStorage.getItem('token'), initialized: false }),
  getters: { isAuthenticated: (state) => Boolean(state.token) },
  actions: {
    async login(payload) {
      const requestPayload = {
        login: payload.login ?? payload.email ?? '',
        password: payload.password,
        remember: Boolean(payload.remember),
      }
      const { token, user } = await api.post('/auth/login', requestPayload).then((r) => r.data)
      this.token = token
      this.user = user
      localStorage.setItem('token', token)
    },
    async register(payload, options = { autoLogin: true }) {
      const requestPayload = {
        name: payload.name,
        email: payload.email,
        password: payload.password,
        password_confirmation: payload.password_confirmation,
        role: 'student',
      }
      const { token, user } = await api.post('/auth/register', requestPayload).then((r) => r.data)
      if (options.autoLogin) {
        this.token = token
        this.user = user
        localStorage.setItem('token', token)
      } else {
        this.logoutLocal()
      }
    },
    async bootstrap() {
      if (!this.token) {
        this.initialized = true
        return
      }
      try {
        const { data } = await api.get('/auth/me')
        this.user = data.data || data
      } catch {
        this.logoutLocal()
      } finally {
        this.initialized = true
      }
    },
    async logout() {
      try {
        await api.post('/auth/logout')
      } catch (e) {
        // Ignore API errors during logout
      } finally {
        this.logoutLocal()
      }
    },
    logoutLocal() {
      this.user = null
      this.token = null
      localStorage.removeItem('token')
    },
  },
})
