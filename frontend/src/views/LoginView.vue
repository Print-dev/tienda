<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AccountAccessLayout from '../components/account/AccountAccessLayout.vue'
import { useDemoAccount } from '../composables/useDemoAccount'
import { demoLogin } from '../data/accountDemo'
import { validateEmail } from '../utils/accountValidation'

const route = useRoute()
const router = useRouter()
const { authenticate } = useDemoAccount()
const form = ref({ email: '', password: '', remember: false })
const errors = ref({})
const message = ref('')
const passwordVisible = ref(false)
const loading = ref(false)
const emailError = computed(() => errors.value.email || '')

function fillDemoAccount() {
  form.value.email = demoLogin.email
  form.value.password = demoLogin.password
  errors.value = {}
  message.value = ''
}

async function submit() {
  errors.value = {}
  message.value = ''
  const emailIssue = validateEmail(form.value.email)
  if (emailIssue) errors.value.email = emailIssue
  if (!form.value.password) errors.value.password = 'Ingresa tu contraseña.'
  if (Object.keys(errors.value).length) return
  loading.value = true
  await new Promise((resolve) => window.setTimeout(resolve, 380))
  const result = authenticate(form.value.email, form.value.password, form.value.remember)
  loading.value = false
  if (!result.ok) {
    message.value = result.reason
    return
  }
  const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') && !route.query.redirect.startsWith('//')
    ? route.query.redirect
    : { name: 'account-home' }
  await router.replace(redirect)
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
      <div class="account-demo-credentials"><span class="eyebrow">ACCESO DE DEMOSTRACIÓN</span><div><span>{{ demoLogin.email }}</span><span>{{ demoLogin.password }}</span></div><button type="button" @click="fillDemoAccount">Usar cuenta de demostración</button></div>
      <p class="account-demo-note">Esta sesión es local para probar la interfaz. No uses una contraseña real.</p>
    </div>
  </AccountAccessLayout>
</template>
