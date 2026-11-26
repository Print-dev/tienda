<script setup>
import { computed, ref } from 'vue'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import { useDemoAccount } from '../../composables/useDemoAccount'
import { validateProfile } from '../../utils/accountValidation'

const { currentUser, updateProfile, changePassword, hasAccountEmail } = useDemoAccount()
const form = ref({ ...currentUser.value })
const errors = ref({})
const profileMessage = ref('')
const profileStatus = ref('')
const passwordForm = ref({ current: '', next: '', confirm: '' })
const passwordError = ref('')
const passwordMessage = ref('')
const initials = computed(() => `${currentUser.value.firstName[0]}${currentUser.value.lastName[0]}`.toLocaleUpperCase('es'))

function saveProfile() {
  profileMessage.value = ''
  const hasDuplicate = form.value.email.toLocaleLowerCase('es') !== currentUser.value.email.toLocaleLowerCase('es') && hasAccountEmail(form.value.email)
  errors.value = validateProfile(form.value, hasDuplicate)
  if (Object.keys(errors.value).length) {
    profileStatus.value = 'error'
    profileMessage.value = 'Revisa los campos marcados antes de guardar.'
    return
  }
  const result = updateProfile(form.value)
  profileStatus.value = result.ok ? 'success' : 'error'
  profileMessage.value = result.ok ? 'Tus datos se guardaron en este dispositivo.' : result.reason
}

function savePassword() {
  passwordError.value = ''
  passwordMessage.value = ''
  if (!passwordForm.value.current) passwordError.value = 'Ingresa tu contraseña actual.'
  else if (passwordForm.value.next.length < 8) passwordError.value = 'La nueva contraseña debe tener al menos 8 caracteres.'
  else if (passwordForm.value.next !== passwordForm.value.confirm) passwordError.value = 'Las contraseñas nuevas no coinciden.'
  if (passwordError.value) return
  const result = changePassword(passwordForm.value.current, passwordForm.value.next)
  if (!result.ok) {
    passwordError.value = result.reason
    return
  }
  passwordForm.value = { current: '', next: '', confirm: '' }
  passwordMessage.value = 'La contraseña cambió solo para esta demostración en la pestaña actual.'
}
</script>

<template>
  <div class="account-profile-page">
    <AccountPageHeading title="Mi perfil" description="Mantén tus datos personales actualizados." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mi perfil' }]" />
    <form class="account-panel account-profile-panel" novalidate @submit.prevent="saveProfile">
      <div class="account-panel-heading"><div><span class="eyebrow">DATOS PERSONALES</span><h2>Tu información</h2></div><span class="account-profile-avatar" aria-hidden="true">{{ initials }}</span></div>
      <div class="account-form-grid">
        <label class="account-field" :class="{ 'has-error': errors.firstName }" for="profile-first-name"><span>Nombres</span><input id="profile-first-name" v-model.trim="form.firstName" autocomplete="given-name"><small v-if="errors.firstName" class="field-error" role="alert">{{ errors.firstName }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.lastName }" for="profile-last-name"><span>Apellidos</span><input id="profile-last-name" v-model.trim="form.lastName" autocomplete="family-name"><small v-if="errors.lastName" class="field-error" role="alert">{{ errors.lastName }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.email }" for="profile-email"><span>Correo electrónico</span><input id="profile-email" v-model.trim="form.email" type="email" autocomplete="email"><small v-if="errors.email" class="field-error" role="alert">{{ errors.email }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.phone }" for="profile-phone"><span>Celular</span><input id="profile-phone" v-model="form.phone" type="tel" maxlength="9" inputmode="numeric" autocomplete="tel-national" @input="form.phone = form.phone.replace(/\D/g, '')"><small v-if="errors.phone" class="field-error" role="alert">{{ errors.phone }}</small></label>
        <label class="account-field" for="profile-document-type"><span>Tipo de documento</span><select id="profile-document-type" v-model="form.documentType"><option value="DNI">DNI</option><option value="RUC">RUC</option></select></label>
        <label class="account-field" :class="{ 'has-error': errors.documentNumber }" for="profile-document-number"><span>Número de {{ form.documentType }}</span><input id="profile-document-number" v-model="form.documentNumber" :maxlength="form.documentType === 'DNI' ? 8 : 11" inputmode="numeric" @input="form.documentNumber = form.documentNumber.replace(/\D/g, '')"><small v-if="errors.documentNumber" class="field-error" role="alert">{{ errors.documentNumber }}</small></label>
        <label class="account-field" for="profile-birth-date"><span>Fecha de nacimiento <small>(opcional)</small></span><input id="profile-birth-date" v-model="form.birthDate" type="date" autocomplete="bday"></label>
      </div>
      <div class="account-form-feedback" :data-status="profileStatus" role="status">{{ profileMessage }}</div>
      <div class="account-form-actions"><button class="button button-dark" type="submit">Guardar cambios</button></div>
    </form>

    <form class="account-panel account-password-panel" novalidate @submit.prevent="savePassword">
      <div class="account-panel-heading"><div><span class="eyebrow">ACCESO</span><h2>Cambiar contraseña</h2><p>En esta demo, el cambio solo se conserva en memoria.</p></div><span class="account-lock-mark" aria-hidden="true">◇</span></div>
      <div class="account-form-grid">
        <label class="account-field" for="password-current"><span>Contraseña actual</span><input id="password-current" v-model="passwordForm.current" type="password" autocomplete="current-password"></label>
        <span class="account-form-spacer" aria-hidden="true"></span>
        <label class="account-field" for="password-new"><span>Nueva contraseña</span><input id="password-new" v-model="passwordForm.next" type="password" autocomplete="new-password" minlength="8" placeholder="Al menos 8 caracteres"></label>
        <label class="account-field" for="password-confirm"><span>Confirmar contraseña</span><input id="password-confirm" v-model="passwordForm.confirm" type="password" autocomplete="new-password"></label>
      </div>
      <small v-if="passwordError" class="field-error account-password-error" role="alert">{{ passwordError }}</small><div v-if="passwordMessage" class="account-form-feedback" data-status="success" role="status">{{ passwordMessage }}</div>
      <div class="account-form-actions"><button class="button button-outline" type="submit">Actualizar contraseña</button></div>
    </form>
    <p class="account-data-caption">Los cambios se guardan localmente para esta experiencia. No se envían a Laravel ni se guardan contraseñas reales.</p>
  </div>
</template>
