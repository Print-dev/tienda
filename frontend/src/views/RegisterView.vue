<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AccountAccessLayout from '../components/account/AccountAccessLayout.vue'
import { useAuthStore } from '../stores/auth'
import { useShoppingBag } from '../composables/useShoppingBag'
import { passwordStrength, validateRegistration } from '../utils/accountValidation'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const form = ref({ firstName: '', lastName: '', email: '', documentType: 'DNI', documentNumber: '', phone: '', password: '', passwordConfirmation: '', acceptTerms: false })
const errors = ref({})
const loading = ref(false)
const message = ref('')
const passwordVisible = ref(false)
const strength = computed(() => passwordStrength(form.value.password))
const strengthName = computed(() => strength.value.score < 2 ? 'weak' : strength.value.score < 4 ? 'medium' : 'strong')

async function submit() {
  message.value = ''
  errors.value = validateRegistration(form.value)
  if (Object.keys(errors.value).length) return // si es que tiene campos inválidos, no se envía el formulario
  loading.value = true

  try {
    await authStore.register({
      name: `${form.value.firstName} ${form.value.lastName}`.trim(),
      email: form.value.email,
      numerocel: form.value.phone,
      tipodocumento: form.value.documentType,
      numdocumento: form.value.documentNumber,
      password: form.value.password,
      password_confirmation: form.value.passwordConfirmation,
      acceptTerms: form.value.acceptTerms,
    })
    await useShoppingBag().initialize(true).catch(() => {})
    await router.replace(safeInternalRedirect(route.query.redirect) ?? { name: 'account-home' })
  } catch (error) {
    const responseErrors = error.response?.data?.errors ?? {}
    errors.value = {
      firstName: responseErrors.name?.[0],
      email: responseErrors.email?.[0],
      phone: responseErrors.numerocel?.[0],
      documentType: responseErrors.tipodocumento?.[0],
      documentNumber: responseErrors.numdocumento?.[0],
      password: responseErrors.password?.[0],
      passwordConfirmation: responseErrors.password_confirmation?.[0],
      acceptTerms: responseErrors.acceptTerms?.[0],
    }
    message.value = error.response?.status === 429
      ? 'Se recibieron demasiadas solicitudes. Espera un minuto e inténtalo de nuevo.'
      : error.response?.data?.message || 'No se pudo crear la cuenta. Revisa los datos e inténtalo de nuevo.'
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
    <div class="account-auth-form account-register-form">
      <nav class="account-breadcrumbs" aria-label="Migas de pan"><RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span><span aria-current="page">Crear cuenta</span></nav>
      <span class="eyebrow">TU ESPACIO EN NOMA</span><h1>Crea tu cuenta</h1><p class="account-auth-intro">Guarda tus prendas favoritas y consulta tus compras en un mismo lugar.</p>
      <form class="account-form" novalidate @submit.prevent="submit">
        <div class="account-form-grid">
          <label class="account-field" :class="{ 'has-error': errors.firstName }" for="register-first-name"><span>Nombres</span><input id="register-first-name" v-model.trim="form.firstName" autocomplete="given-name" placeholder="Tus nombres"><small v-if="errors.firstName" class="field-error" role="alert">{{ errors.firstName }}</small></label>
          <label class="account-field" :class="{ 'has-error': errors.lastName }" for="register-last-name"><span>Apellidos</span><input id="register-last-name" v-model.trim="form.lastName" autocomplete="family-name" placeholder="Tus apellidos"><small v-if="errors.lastName" class="field-error" role="alert">{{ errors.lastName }}</small></label>
          <label class="account-field account-field-wide" :class="{ 'has-error': errors.email }" for="register-email"><span>Correo electrónico</span><input id="register-email" v-model.trim="form.email" type="email" autocomplete="email" placeholder="nombre@correo.com"><small v-if="errors.email" class="field-error" role="alert">{{ errors.email }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.documentType }" for="register-document-type"><span>Tipo de documento</span><select id="register-document-type" v-model="form.documentType"><option value="DNI">DNI</option><option value="RUC">RUC</option></select><small v-if="errors.documentType" class="field-error" role="alert">{{ errors.documentType }}</small></label>
          <label class="account-field" :class="{ 'has-error': errors.documentNumber }" for="register-document-number"><span>{{ form.documentType }}</span><input id="register-document-number" v-model="form.documentNumber" :maxlength="form.documentType === 'DNI' ? 8 : 11" inputmode="numeric" placeholder="Número de documento" @input="form.documentNumber = form.documentNumber.replace(/\D/g, '')"><small v-if="errors.documentNumber" class="field-error" role="alert">{{ errors.documentNumber }}</small></label>
          <label class="account-field account-field-wide" :class="{ 'has-error': errors.phone }" for="register-phone"><span>Celular</span><input id="register-phone" v-model="form.phone" type="tel" maxlength="9" inputmode="numeric" autocomplete="tel-national" placeholder="9 dígitos" @input="form.phone = form.phone.replace(/\D/g, '')"><small v-if="errors.phone" class="field-error" role="alert">{{ errors.phone }}</small></label>
          <label class="account-field" :class="{ 'has-error': errors.password }" for="register-password"><span>Contraseña</span><span class="account-password-wrap"><input id="register-password" v-model="form.password" :type="passwordVisible ? 'text' : 'password'" autocomplete="new-password" placeholder="Al menos 8 caracteres"><button type="button" :aria-label="passwordVisible ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="passwordVisible = !passwordVisible">{{ passwordVisible ? 'Ocultar' : 'Mostrar' }}</button></span><small v-if="errors.password" class="field-error" role="alert">{{ errors.password }}</small><span class="password-strength" :data-strength="strengthName"><span><i :style="{ width: `${strength.score * 20}%` }"></i></span><small>Seguridad {{ strength.label.toLocaleLowerCase('es') }}</small></span></label>
          <label class="account-field" :class="{ 'has-error': errors.passwordConfirmation }" for="register-password-confirm"><span>Confirmar contraseña</span><input id="register-password-confirm" v-model="form.passwordConfirmation" :type="passwordVisible ? 'text' : 'password'" autocomplete="new-password" placeholder="Repite la contraseña"><small v-if="errors.passwordConfirmation" class="field-error" role="alert">{{ errors.passwordConfirmation }}</small></label>
        </div>
        <label class="account-check account-terms-check"><input v-model="form.acceptTerms" type="checkbox"><span>Acepto los términos y condiciones.</span></label>
        <small v-if="errors.acceptTerms" class="field-error" role="alert">{{ errors.acceptTerms }}</small>
        <small v-if="message" class="account-form-alert" role="alert">{{ message }}</small>
        <button class="button button-dark account-submit" type="submit" :disabled="loading"><span>{{ loading ? 'Creando tu cuenta…' : 'Crear cuenta' }}</span><span v-if="loading" class="account-button-spinner" aria-hidden="true"></span></button>
      </form>
      <p class="account-auth-switch">¿Ya tienes una cuenta? <RouterLink :to="{ name: 'login' }">Iniciar sesión</RouterLink></p>
    </div>
  </AccountAccessLayout>
</template>
