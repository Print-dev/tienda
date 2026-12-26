<script setup>
import { RouterLink } from 'vue-router'

defineProps({
  addresses: { type: Array, default: () => [] },
  modelValue: { type: String, default: '' },
  error: { type: String, default: '' },
  loading: Boolean,
})
const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <section id="shipping-address" class="checkout-section" aria-labelledby="address-title">
    <div class="checkout-section-heading"><span class="checkout-step">03</span><div><h2 id="address-title">Dirección de entrega</h2><p>¿Dónde te gustaría recibir tu pedido?</p></div></div>
    <div v-if="addresses.length" class="choice-list" role="radiogroup" aria-label="Direcciones guardadas">
      <button
        v-for="address in addresses"
        :key="address.id"
        class="choice-card shipping-choice"
        :class="{ 'is-selected': modelValue === String(address.id) }"
        type="button"
        role="radio"
        :aria-checked="modelValue === String(address.id)"
        :disabled="loading"
        @click="emit('update:modelValue', String(address.id))"
      >
        <span class="choice-radio"></span>
        <span class="choice-card-content">
          <strong>{{ address.label || 'Dirección' }} <small v-if="address.is_default">PREDETERMINADA</small></strong>
          <span>{{ address.nombre_destinatario }} · {{ address.telefono }}</span>
          <span>{{ [address.direccion, address.distrito, address.provincia, address.departamento].filter(Boolean).join(', ') }}</span>
          <small v-if="address.referencia">Referencia: {{ address.referencia }}</small>
        </span>
      </button>
    </div>
    <p v-else class="location-note">Aún no tienes direcciones guardadas. Agrega una dirección en tu cuenta para continuar con la entrega.</p>
    <small v-if="error" class="field-error choice-error" role="alert">{{ error }}</small>
    <RouterLink class="account-text-action" :to="{ name: 'account-addresses' }">Administrar mis direcciones</RouterLink>
  </section>
</template>
