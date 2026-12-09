import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api, { fetchCsrfCookie } from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const initialized = ref(false)
  let initializationRequest = null

  const isAuthenticated = computed(() => user.value !== null)

  async function initialize() {
    if (initialized.value) return
    if (initializationRequest) return initializationRequest

    initializationRequest = (async () => {
      try {
        const { data } = await api.get('/auth/me')
        user.value = data.data
      } catch (error) {
        user.value = null
        if (error.response?.status !== 401) {
          console.error('No se pudo comprobar la sesión.', error)
        }
      } finally {
        initialized.value = true
        initializationRequest = null
      }
    })()

    return initializationRequest
  }

  async function login(credentials) {
    await fetchCsrfCookie()
    const { data } = await api.post('/auth/login', credentials)
    user.value = data.data
    initialized.value = true
    return user.value
  }

  async function register(profile) {
    await fetchCsrfCookie()
    const { data } = await api.post('/auth/register', profile)
    user.value = data.data
    initialized.value = true
    return user.value
  }

  async function logout() {
    await fetchCsrfCookie()
    try {
      await api.post('/auth/logout')
      user.value = null
      initialized.value = true
    } catch (error) {
      if (error.response?.status === 401) {
        user.value = null
        initialized.value = true
        return
      }
      throw error
    }
  }

  async function updateProfile(profile) {
    try {
      const { data } = await api.put('/perfil', profile)
      user.value = data.data
      return user.value
    } catch (error) {
      if (error.response?.status === 401) {
        user.value = null
      }
      throw error
    }
  }

  return { user, initialized, isAuthenticated, initialize, login, register, logout, updateProfile }
})
