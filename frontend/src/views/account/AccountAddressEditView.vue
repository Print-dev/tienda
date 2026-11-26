<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import AccountAddressForm from '../../components/account/AccountAddressForm.vue'
import { useDemoAccount } from '../../composables/useDemoAccount'
import { accountLocations } from '../../data/accountDemo'
import { validateAddress } from '../../utils/accountValidation'

const route = useRoute()
const router = useRouter()
const { addresses, saveAddress } = useDemoAccount()
const addressId = computed(() => String(route.params.addressId ?? ''))
const editing = computed(() => Boolean(addressId.value))
const errors = ref({})
const message = ref('')
const emptyAddress = () => ({ id: '', label: '', recipient: '', phone: '', department: '', province: '', district: '', address: '', reference: '', isDefault: addresses.value.length === 0 })
const form = ref(emptyAddress())

function loadAddress() {
  errors.value = {}
  message.value = ''
  if (!editing.value) {
    form.value = emptyAddress()
    return
  }
  const existing = addresses.value.find((address) => address.id === addressId.value)
  if (!existing) {
    router.replace({ name: 'account-addresses' })
    return
  }
  form.value = { ...existing }
}

watch(addressId, loadAddress, { immediate: true })

function submit() {
  errors.value = validateAddress(form.value)
  if (Object.keys(errors.value).length) return
  const result = saveAddress(form.value)
  if (!result.ok) {
    message.value = result.reason
    return
  }
  router.push({ name: 'account-addresses' })
}
</script>

<template>
  <div class="account-address-edit-page">
    <AccountPageHeading :title="editing ? 'Editar dirección' : 'Agregar dirección'" description="Usa datos claros para que tu entrega llegue al lugar correcto." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis direcciones', to: { name: 'account-addresses' } }, { label: editing ? 'Editar dirección' : 'Nueva dirección' }]" />
    <form class="account-panel" novalidate @submit.prevent="submit">
      <div class="account-panel-heading"><div><span class="eyebrow">DATOS DE ENTREGA</span><h2>{{ editing ? 'Actualiza tu dirección' : 'Un lugar para recibir tus prendas' }}</h2><p>Los departamentos y distritos son datos locales de demostración.</p></div></div>
      <AccountAddressForm v-model="form" :errors="errors" :locations="accountLocations" />
      <small v-if="message" class="account-form-alert" role="alert">{{ message }}</small>
      <div class="account-form-actions"><button class="button button-outline" type="button" @click="router.push({ name: 'account-addresses' })">Cancelar</button><button class="button button-dark" type="submit">{{ editing ? 'Guardar dirección' : 'Agregar dirección' }}</button></div>
    </form>
  </div>
</template>
