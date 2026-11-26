<script setup>
const props = defineProps({ modelValue: { type: Object, required: true }, errors: { type: Object, default: () => ({}) } })
const emit = defineEmits(['update:modelValue'])

function update(key, value) {
  emit('update:modelValue', { ...props.modelValue, [key]: value })
}
</script>

<template>
  <section id="buyer-data" class="checkout-section" aria-labelledby="buyer-title">
    <div class="checkout-section-heading"><span class="checkout-step">01</span><div><h2 id="buyer-title">Datos del comprador</h2><p>Usaremos estos datos para contactarte sobre tu pedido.</p></div></div>
    <div class="checkout-fields">
      <label class="checkout-field" :class="{ 'has-error': errors.firstName }" for="buyer-first-name"><span>Nombres <b>*</b></span><input id="buyer-first-name" :value="modelValue.firstName" autocomplete="given-name" placeholder="Como aparece en tu documento" :aria-invalid="!!errors.firstName" @input="update('firstName', $event.target.value)"><small v-if="errors.firstName" class="field-error" role="alert">{{ errors.firstName }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.lastName }" for="buyer-last-name"><span>Apellidos <b>*</b></span><input id="buyer-last-name" :value="modelValue.lastName" autocomplete="family-name" placeholder="Tus apellidos" :aria-invalid="!!errors.lastName" @input="update('lastName', $event.target.value)"><small v-if="errors.lastName" class="field-error" role="alert">{{ errors.lastName }}</small></label>
      <label class="checkout-field" for="buyer-document-type"><span>Tipo de documento <b>*</b></span><select id="buyer-document-type" :value="modelValue.documentType" @change="update('documentType', $event.target.value)"><option value="DNI">DNI</option><option value="RUC">RUC</option></select></label>
      <label class="checkout-field" :class="{ 'has-error': errors.documentNumber }" for="buyer-document-number"><span>Número de documento <b>*</b></span><input id="buyer-document-number" :value="modelValue.documentNumber" :maxlength="modelValue.documentType === 'DNI' ? 8 : 11" inputmode="numeric" autocomplete="off" :placeholder="modelValue.documentType === 'DNI' ? '8 dígitos' : '11 dígitos'" :aria-invalid="!!errors.documentNumber" @input="update('documentNumber', $event.target.value.replace(/\D/g, ''))"><small v-if="errors.documentNumber" class="field-error" role="alert">{{ errors.documentNumber }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.email }" for="buyer-email"><span>Correo electrónico <b>*</b></span><input id="buyer-email" :value="modelValue.email" type="email" autocomplete="email" placeholder="nombre@correo.com" :aria-invalid="!!errors.email" @input="update('email', $event.target.value)"><small v-if="errors.email" class="field-error" role="alert">{{ errors.email }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.phone }" for="buyer-phone"><span>Número de celular <b>*</b></span><input id="buyer-phone" :value="modelValue.phone" type="tel" maxlength="9" inputmode="numeric" autocomplete="tel-national" placeholder="9 dígitos" :aria-invalid="!!errors.phone" @input="update('phone', $event.target.value.replace(/\D/g, ''))"><small v-if="errors.phone" class="field-error" role="alert">{{ errors.phone }}</small></label>
    </div>
  </section>
</template>
