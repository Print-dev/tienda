<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import AccountAddressForm from '../../components/account/AccountAddressForm.vue'
import { useAddressesStore } from '../../stores/addresses'
import { accountLocations } from '../../data/accountDemo'
import { validateAddress } from '../../utils/accountValidation'

const route = useRoute()
const router = useRouter()
const addressesStore = useAddressesStore()
const { addresses, loading, saving, error: storeError } = storeToRefs(addressesStore)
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

function applyApiErrors(error) {
  const fields = {
    label: 'label',
    nombre_destinatario: 'recipient',
    telefono: 'phone',
    departamento: 'department',
    provincia: 'province',
    distrito: 'district',
    direccion: 'address',
    referencia: 'reference',
  }
  const apiErrors = error.response?.data?.errors ?? {}
  for (const [key, messages] of Object.entries(apiErrors)) {
    const field = fields[key]
    if (field) errors.value[field] = messages?.[0] ?? 'Revisa este campo.'
    else message.value = messages?.[0] ?? error.response?.data?.message ?? 'No se pudo guardar la dirección.'
  }
  if (!Object.keys(apiErrors).length) {
    message.value = error.response?.data?.message ?? addressesStore.error ?? 'No se pudo guardar la dirección. Inténtalo de nuevo.'
  }
}

watch(addressId, () => {
  if (addressesStore.addresses.length || !addressesStore.loading) loadAddress()
})

onMounted(async () => {
  try {
    await addressesStore.fetchAddresses()
    loadAddress()
  } catch {
    message.value = addressesStore.error
  }
})

async function submit() {
  message.value = ''
  errors.value = validateAddress(form.value)
  if (Object.keys(errors.value).length) return
  try {
    if (editing.value) await addressesStore.updateAddress(form.value)
    else await addressesStore.createAddress(form.value)
    await router.push({ name: 'account-addresses' })
  } catch (error) {
    applyApiErrors(error)
  }
}
</script>

<template>
  <div class="account-address-edit-page">
    <AccountPageHeading :title="editing ? 'Editar dirección' : 'Agregar dirección'" description="Usa datos claros para que tu entrega llegue al lugar correcto." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis direcciones', to: { name: 'account-addresses' } }, { label: editing ? 'Editar dirección' : 'Nueva dirección' }]" />
    <form class="account-panel" novalidate @submit.prevent="submit">
      <div class="account-panel-heading"><div><span class="eyebrow">DATOS DE ENTREGA</span><h2>{{ editing ? 'Actualiza tu dirección' : 'Un lugar para recibir tus prendas' }}</h2><p>Selecciona tu departamento, provincia y distrito.</p></div></div>
      <p v-if="loading" class="account-data-caption" role="status">Cargando la dirección...</p>
      <AccountAddressForm v-model="form" :errors="errors" :locations="accountLocations" />
      <small v-if="message" class="account-form-alert" role="alert">{{ message }}</small>
      <small v-else-if="storeError" class="account-form-alert" role="alert">{{ storeError }}</small>
      <div class="account-form-actions"><button class="button button-outline" type="button" :disabled="saving" @click="router.push({ name: 'account-addresses' })">Cancelar</button><button class="button button-dark" type="submit" :disabled="saving || loading || (editing && !addresses.length)">{{ saving ? 'Guardando...' : editing && loading ? 'Cargando...' : editing ? 'Guardar dirección' : 'Agregar dirección' }}</button></div>
    </form>
  </div>
</template>
