<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import { useAuthStore } from '../../stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const form = ref({ name: '', email: '', numerocel: '', tipodocumento: '', numdocumento: '' })
const errors = ref({})
const profileMessage = ref('')
const profileStatus = ref('')
const saving = ref(false)
const initials = computed(() => String(authStore.user?.name ?? '')
  .trim()
  .split(/\s+/)
  .slice(0, 2)
  .map((part) => part[0] ?? '')
  .join('')
  .toLocaleUpperCase('es'))

watch(() => authStore.user, (user) => {
  if (!user) return
  form.value = {
    name: user.name ?? '',
    email: user.email ?? '',
    numerocel: user.numerocel ?? '',
    tipodocumento: user.tipodocumento ?? '',
    numdocumento: user.numdocumento ?? '',
  }
}, { immediate: true })

async function saveProfile() {
  errors.value = {}
  profileMessage.value = ''
  profileStatus.value = ''
  saving.value = true

  try {
    await authStore.updateProfile(form.value)
    profileStatus.value = 'success'
    profileMessage.value = 'Tus datos se actualizaron correctamente.'
  } catch (error) {
    const responseErrors = error.response?.data?.errors ?? {}
    errors.value = Object.fromEntries(
      ['name', 'email', 'numerocel', 'tipodocumento', 'numdocumento']
        .filter((field) => responseErrors[field]?.length)
        .map((field) => [field, responseErrors[field][0]]),
    )
    profileStatus.value = 'error'

    if (error.response?.status === 401) {
      await router.replace({ name: 'login', query: { redirect: route.fullPath } })
      return
    }

    profileMessage.value = error.response?.status === 419
      ? 'La sesión de seguridad expiró. Vuelve a intentarlo.'
      : error.response?.status === 422
        ? 'Revisa los campos marcados antes de guardar.'
        : 'No se pudieron guardar los cambios. Revisa tu conexión e inténtalo de nuevo.'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="account-profile-page">
    <AccountPageHeading title="Mi perfil" description="Mantén tus datos personales actualizados." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mi perfil' }]" />
    <form class="account-panel account-profile-panel" novalidate @submit.prevent="saveProfile">
      <div class="account-panel-heading"><div><span class="eyebrow">DATOS PERSONALES</span><h2>Tu información</h2></div><span class="account-profile-avatar" aria-hidden="true">{{ initials }}</span></div>
      <div class="account-form-grid">
        <label class="account-field account-field-wide" :class="{ 'has-error': errors.name }" for="profile-name"><span>Nombre completo</span><input id="profile-name" v-model.trim="form.name" autocomplete="name"><small v-if="errors.name" class="field-error" role="alert">{{ errors.name }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.email }" for="profile-email"><span>Correo electrónico</span><input id="profile-email" v-model.trim="form.email" type="email" autocomplete="email"><small v-if="errors.email" class="field-error" role="alert">{{ errors.email }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.numerocel }" for="profile-phone"><span>Celular</span><input id="profile-phone" v-model="form.numerocel" type="tel" maxlength="9" inputmode="numeric" autocomplete="tel-national" @input="form.numerocel = form.numerocel.replace(/\D/g, '')"><small v-if="errors.numerocel" class="field-error" role="alert">{{ errors.numerocel }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.tipodocumento }" for="profile-document-type"><span>Tipo de documento</span><select id="profile-document-type" v-model="form.tipodocumento"><option value="">Sin especificar</option><option value="DNI">DNI</option><option value="RUC">RUC</option></select><small v-if="errors.tipodocumento" class="field-error" role="alert">{{ errors.tipodocumento }}</small></label>
        <label class="account-field" :class="{ 'has-error': errors.numdocumento }" for="profile-document-number"><span>Número de documento</span><input id="profile-document-number" v-model="form.numdocumento" :maxlength="form.tipodocumento === 'RUC' ? 11 : 8" inputmode="numeric" @input="form.numdocumento = form.numdocumento.replace(/\D/g, '')"><small v-if="errors.numdocumento" class="field-error" role="alert">{{ errors.numdocumento }}</small></label>
      </div>
      <div v-if="profileMessage" class="account-form-feedback" :data-status="profileStatus" role="status">{{ profileMessage }}</div>
      <div class="account-form-actions"><button class="button button-dark" type="submit" :disabled="saving"><span>{{ saving ? 'Guardando…' : 'Guardar cambios' }}</span></button></div>
    </form>
  </div>
</template>
