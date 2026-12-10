<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AccountAccessLayout from '../components/account/AccountAccessLayout.vue'
import { useAuthStore } from '../stores/auth'
import { useShoppingBag } from '../composables/useShoppingBag'
import { validateEmail } from '../utils/accountValidation'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const form = ref({ email: '', password: '', remember: false })
const errors = ref({})
const message = ref('')
const passwordVisible = ref(false)
const loading = ref(false)
const emailError = computed(() => errors.value.email || '')

async function submit() {
  errors.value = {}
  message.value = ''
  const emailIssue = validateEmail(form.value.email)
  if (emailIssue) errors.value.email = emailIssue
  if (!form.value.password) errors.value.password = 'Ingresa tu contraseña.'
  if (Object.keys(errors.value).length) return
  loading.value = true

  try {
    await authStore.login(form.value)
    await useShoppingBag().initialize(true).catch(() => {})
    const redirect = safeInternalRedirect(route.query.redirect)
    await router.replace(redirect ?? { name: 'account-home' })
  } catch (error) {
    const status = error.response?.status
    if (status === 422) {
      message.value = error.response.data?.message || 'El correo o la contraseña no son correctos.'
    } else if (status === 429) {
      message.value = 'Has intentado iniciar sesión varias veces. Espera un minuto e inténtalo de nuevo.'
    } else {
      message.value = 'No se pudo iniciar sesión. Revisa tu conexión e inténtalo de nuevo.'
    }
  } finally {
    loading.value = false
  }
}

function safeInternalRedirect(value) {
  if (typeof value !== 'string') return null

  try {
    const target = new URL(value, window.location.origin)
    if (target.origin !== window.location.origin) return null

    const path = `${target.pathname}${target.search}${target.hash}`
    const resolved = router.resolve(path)
    return resolved.matched.length && !resolved.meta.guestOnly ? path : null
  } catch {
    return null
  }
}
</script>

<template>
  <AccountAccessLayout>
    <div class="account-auth-form">
      <nav class="account-breadcrumbs" aria-label="Migas de pan"><RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span><span aria-current="page">Iniciar sesión</span></nav>
      <span class="eyebrow">QUÉ BUENO TENERTE DE VUELTA</span>
      <h1>Inicia sesión</h1>
      <p class="account-auth-intro">Entra a tu espacio para revisar pedidos, direcciones y prendas guardadas.</p>
      <form class="account-form" novalidate @submit.prevent="submit">
        <label class="account-field" :class="{ 'has-error': emailError }" for="login-email"><span>Correo electrónico</span><input id="login-email" v-model.trim="form.email" type="email" autocomplete="email" placeholder="nombre@correo.com" :aria-invalid="!!emailError"><small v-if="emailError" class="field-error" role="alert">{{ emailError }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.password }" for="login-password"><span>Contraseña</span><span class="account-password-wrap"><input id="login-password" v-model="form.password" :type="passwordVisible ? 'text' : 'password'" autocomplete="current-password" placeholder="Tu contraseña" :aria-invalid="!!errors.password"><button type="button" :aria-label="passwordVisible ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="passwordVisible = !passwordVisible">{{ passwordVisible ? 'Ocultar' : 'Mostrar' }}</button></span><small v-if="errors.password" class="field-error" role="alert">{{ errors.password }}</small></label>
        <small v-if="message" class="account-form-alert" role="alert">{{ message }}</small>
        <div class="account-login-options"><label class="account-check"><input v-model="form.remember" type="checkbox"><span>Recordar sesión en este dispositivo</span></label><RouterLink :to="{ name: 'password-recovery' }">¿Olvidaste tu contraseña?</RouterLink></div>
        <button class="button button-dark account-submit" type="submit" :disabled="loading"><span>{{ loading ? 'Verificando…' : 'Iniciar sesión' }}</span><span v-if="loading" class="account-button-spinner" aria-hidden="true"></span></button>
      </form>
      <p class="account-auth-switch">¿Aún no tienes una cuenta? <RouterLink :to="{ name: 'register' }">Crear una cuenta</RouterLink></p>
    </div>
  </AccountAccessLayout>
</template>
