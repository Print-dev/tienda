<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { storeToRefs } from 'pinia'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import { useAddressesStore } from '../../stores/addresses'

const addressesStore = useAddressesStore()
const { addresses, loading, saving, error } = storeToRefs(addressesStore)
const deleteCandidate = ref('')
const actionError = ref('')

onMounted(() => addressesStore.fetchAddresses().catch(() => {}))

async function removeAddress(id) {
  if (deleteCandidate.value !== id) {
    deleteCandidate.value = id
    return
  }
  actionError.value = ''
  try {
    await addressesStore.deleteAddress(id)
    deleteCandidate.value = ''
  } catch {
    actionError.value = addressesStore.error
  }
}

async function makePrimary(id) {
  actionError.value = ''
  try {
    await addressesStore.makeDefault(id)
  } catch {
    actionError.value = addressesStore.error
  }
}
</script>

<template>
  <div class="account-addresses-page">
    <AccountPageHeading title="Mis direcciones" description="Guarda tus lugares de entrega para futuras compras." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis direcciones' }]" />
    <div class="account-section-title account-addresses-toolbar"><div><span class="eyebrow">LUGARES GUARDADOS</span><h2>{{ addresses.length }} {{ addresses.length === 1 ? 'dirección' : 'direcciones' }}</h2></div><RouterLink v-if="addresses.length < 10" class="button button-dark" :to="{ name: 'account-address-new' }"><span aria-hidden="true">＋</span> Agregar dirección</RouterLink></div>
    <p v-if="loading" class="account-data-caption" role="status">Cargando tus direcciones...</p>
    <div v-else-if="error" class="account-form-alert" role="alert"><p>{{ error }}</p><button class="button button-outline" type="button" @click="addressesStore.fetchAddresses(true).catch(() => {})">Intentar de nuevo</button></div>
    <p v-if="actionError" class="account-form-alert" role="alert">{{ actionError }}</p>
    <div v-if="addresses.length" class="account-address-grid">
      <article v-for="address in addresses" :key="address.id" class="account-address-card" :class="{ 'is-default': address.isDefault }">
        <div class="account-address-card-top"><span class="account-address-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg></span><div><span class="account-address-label">{{ address.label }}</span><span v-if="address.isDefault" class="account-default-badge">Principal</span></div><RouterLink class="account-address-edit" :to="{ name: 'account-address-edit', params: { addressId: address.id } }" :aria-label="`Editar dirección ${address.label}`">Editar</RouterLink></div>
        <strong class="account-address-recipient">{{ address.recipient }}</strong><span class="account-address-phone">{{ address.phone }}</span>
        <p>{{ address.address }}<span v-if="address.reference"> · {{ address.reference }}</span></p><span class="account-address-location">{{ address.district }}, {{ address.province }}, {{ address.department }}</span>
        <div class="account-address-actions"><button v-if="!address.isDefault" class="account-text-action" type="button" :disabled="saving" @click="makePrimary(address.id)">Hacer principal</button><button class="account-delete-action" type="button" :disabled="saving" @click="removeAddress(address.id)">{{ deleteCandidate === address.id ? 'Confirmar eliminación' : 'Eliminar' }}</button><button v-if="deleteCandidate === address.id" class="account-cancel-delete" type="button" @click="deleteCandidate = ''">Cancelar</button></div>
      </article>
    </div>
    <section v-else-if="!loading && !error" class="account-empty-state"><span class="account-empty-symbol" aria-hidden="true">⌖</span><h2>Aún no guardaste direcciones</h2><p>Agrega una dirección para tenerla preparada cuando compres.</p><RouterLink class="button button-dark" :to="{ name: 'account-address-new' }">Agregar dirección</RouterLink></section>
    <p class="account-data-caption">Puedes guardar hasta 10 direcciones en tu cuenta.</p>
  </div>
</template>
