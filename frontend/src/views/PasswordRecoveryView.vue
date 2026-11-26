<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import AccountAccessLayout from '../components/account/AccountAccessLayout.vue'
import { useDemoAccount } from '../composables/useDemoAccount'
import { validateEmail } from '../utils/accountValidation'

const { requestPasswordReset } = useDemoAccount()
const email = ref('')
const error = ref('')
const requested = ref(false)
const loading = ref(false)

async function submit() {
  error.value = validateEmail(email.value)
  if (error.value) return
  loading.value = true
  await new Promise((resolve) => window.setTimeout(resolve, 360))
  requestPasswordReset(email.value)
  loading.value = false
  requested.value = true
}
</script>

<template>
  <AccountAccessLayout>
    <div class="account-auth-form account-recovery-form">
      <nav class="account-breadcrumbs" aria-label="Migas de pan"><RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span><RouterLink :to="{ name: 'login' }">Iniciar sesión</RouterLink><span aria-hidden="true">/</span><span aria-current="page">Recuperar contraseña</span></nav>
      <template v-if="!requested">
        <span class="eyebrow">RECUPERA EL ACCESO</span><h1>¿Olvidaste tu contraseña?</h1><p class="account-auth-intro">Escribe el correo asociado a tu cuenta. Te mostraremos una confirmación de demostración.</p>
        <form class="account-form" novalidate @submit.prevent="submit">
          <label class="account-field" :class="{ 'has-error': error }" for="recovery-email"><span>Correo electrónico</span><input id="recovery-email" v-model.trim="email" type="email" autocomplete="email" placeholder="nombre@correo.com"><small v-if="error" class="field-error" role="alert">{{ error }}</small></label>
          <button class="button button-dark account-submit" type="submit" :disabled="loading"><span>{{ loading ? 'Enviando solicitud…' : 'Solicitar recuperación' }}</span><span v-if="loading" class="account-button-spinner" aria-hidden="true"></span></button>
        </form>
      </template>
      <section v-else class="account-recovery-success" role="status">
        <span class="account-success-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7 12 13l8-6M5 5h14a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/></svg></span>
        <span class="eyebrow">SOLICITUD RECIBIDA</span><h1>Revisa tu correo</h1><p>Si <strong>{{ email }}</strong> está asociado a una cuenta, recibirías instrucciones para recuperar el acceso.</p><small>Esta es una confirmación visual: no enviamos ningún correo.</small>
      </section>
      <RouterLink class="account-back-link" :to="{ name: 'login' }">← Volver a iniciar sesión</RouterLink>
    </div>
  </AccountAccessLayout>
</template>
