<script setup>
const props = defineProps({ modelValue: { type: Object, required: true }, buyer: { type: Object, required: true }, errors: { type: Object, default: () => ({}) } })
const emit = defineEmits(['update:modelValue'])

function update(key, value) {
  emit('update:modelValue', { ...props.modelValue, [key]: value })
}

function copyBuyer() {
  emit('update:modelValue', {
    ...props.modelValue,
    firstName: props.buyer.firstName,
    lastName: props.buyer.lastName,
    dni: props.buyer.documentType === 'DNI' ? props.buyer.documentNumber : props.modelValue.dni,
  })
}
</script>

<template>
  <section id="billing-data" class="checkout-section" aria-labelledby="billing-title">
    <div class="checkout-section-heading"><span class="checkout-step">02</span><div><h2 id="billing-title">Datos de facturación</h2><p>Elige el comprobante para tu compra.</p></div></div>
    <div class="invoice-options" role="group" aria-label="Tipo de comprobante">
      <button type="button" class="invoice-option" :class="{ 'is-selected': modelValue.invoiceType === 'boleta' }" :aria-pressed="modelValue.invoiceType === 'boleta'" @click="update('invoiceType', 'boleta')"><span class="invoice-radio"></span><span><strong>Boleta de venta</strong><small>Para persona natural</small></span></button>
      <button type="button" class="invoice-option" :class="{ 'is-selected': modelValue.invoiceType === 'factura' }" :aria-pressed="modelValue.invoiceType === 'factura'" @click="update('invoiceType', 'factura')"><span class="invoice-radio"></span><span><strong>Factura</strong><small>Para empresa o RUC</small></span></button>
    </div>

    <div v-if="modelValue.invoiceType === 'boleta'" class="checkout-fields billing-fields">
      <div class="billing-context"><span>Datos que aparecerán en la boleta</span><button type="button" @click="copyBuyer">Usar datos del comprador</button></div>
      <label class="checkout-field" :class="{ 'has-error': errors.firstName }" for="billing-first-name"><span>Nombres <b>*</b></span><input id="billing-first-name" :value="modelValue.firstName" autocomplete="off" :aria-invalid="!!errors.firstName" @input="update('firstName', $event.target.value)"><small v-if="errors.firstName" class="field-error" role="alert">{{ errors.firstName }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.lastName }" for="billing-last-name"><span>Apellidos <b>*</b></span><input id="billing-last-name" :value="modelValue.lastName" autocomplete="off" :aria-invalid="!!errors.lastName" @input="update('lastName', $event.target.value)"><small v-if="errors.lastName" class="field-error" role="alert">{{ errors.lastName }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.dni }" for="billing-dni"><span>DNI <b>*</b></span><input id="billing-dni" :value="modelValue.dni" maxlength="8" inputmode="numeric" placeholder="8 dígitos" :aria-invalid="!!errors.dni" @input="update('dni', $event.target.value.replace(/\D/g, ''))"><small v-if="errors.dni" class="field-error" role="alert">{{ errors.dni }}</small></label>
    </div>

    <div v-else class="checkout-fields billing-fields">
      <label class="checkout-field" :class="{ 'has-error': errors.ruc }" for="billing-ruc"><span>RUC <b>*</b></span><input id="billing-ruc" :value="modelValue.ruc" maxlength="11" inputmode="numeric" placeholder="11 dígitos" :aria-invalid="!!errors.ruc" @input="update('ruc', $event.target.value.replace(/\D/g, ''))"><small v-if="errors.ruc" class="field-error" role="alert">{{ errors.ruc }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.businessName }" for="billing-business-name"><span>Razón social <b>*</b></span><input id="billing-business-name" :value="modelValue.businessName" autocomplete="organization" :aria-invalid="!!errors.businessName" @input="update('businessName', $event.target.value)"><small v-if="errors.businessName" class="field-error" role="alert">{{ errors.businessName }}</small></label>
      <label class="checkout-field billing-wide" :class="{ 'has-error': errors.fiscalAddress }" for="billing-fiscal-address"><span>Dirección fiscal <b>*</b></span><input id="billing-fiscal-address" :value="modelValue.fiscalAddress" autocomplete="street-address" :aria-invalid="!!errors.fiscalAddress" @input="update('fiscalAddress', $event.target.value)"><small v-if="errors.fiscalAddress" class="field-error" role="alert">{{ errors.fiscalAddress }}</small></label>
    </div>
    <p class="billing-note">Guardaremos estos datos en el pedido. La emisión electrónica del comprobante se habilitará en una etapa posterior.</p>
  </section>
</template>
