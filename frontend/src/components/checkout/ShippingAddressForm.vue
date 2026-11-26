<script setup>
import { computed } from 'vue'

const props = defineProps({ modelValue: { type: Object, required: true }, locations: { type: Object, required: true }, errors: { type: Object, default: () => ({}) }, buyer: { type: Object, required: true } })
const emit = defineEmits(['update:modelValue'])
const provinces = computed(() => Object.keys(props.locations[props.modelValue.department] ?? {}))
const districts = computed(() => props.locations[props.modelValue.department]?.[props.modelValue.province] ?? [])

function update(key, value) {
  emit('update:modelValue', { ...props.modelValue, [key]: value })
}

function selectDepartment(value) {
  emit('update:modelValue', { ...props.modelValue, department: value, province: '', district: '' })
}

function selectProvince(value) {
  emit('update:modelValue', { ...props.modelValue, province: value, district: '' })
}
</script>

<template>
  <section id="shipping-address" class="checkout-section" aria-labelledby="address-title">
    <div class="checkout-section-heading"><span class="checkout-step">03</span><div><h2 id="address-title">Dirección de entrega</h2><p>¿Dónde te gustaría recibir tu pedido?</p></div></div>
    <div class="shipping-contact"><span class="shipping-contact-icon" aria-hidden="true">↗</span><span><strong>{{ [buyer.firstName, buyer.lastName].filter(Boolean).join(' ') || 'Nombre del comprador' }}</strong><small>{{ buyer.phone || 'Agrega un celular en tus datos' }}</small></span></div>
    <div class="checkout-fields">
      <label class="checkout-field" :class="{ 'has-error': errors.department }" for="shipping-department"><span>Departamento <b>*</b></span><select id="shipping-department" :value="modelValue.department" :aria-invalid="!!errors.department" @change="selectDepartment($event.target.value)"><option value="">Selecciona un departamento</option><option v-for="department in Object.keys(locations)" :key="department" :value="department">{{ department }}</option></select><small v-if="errors.department" class="field-error" role="alert">{{ errors.department }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.province }" for="shipping-province"><span>Provincia <b>*</b></span><select id="shipping-province" :value="modelValue.province" :disabled="!provinces.length" :aria-invalid="!!errors.province" @change="selectProvince($event.target.value)"><option value="">Selecciona una provincia</option><option v-for="province in provinces" :key="province" :value="province">{{ province }}</option></select><small v-if="errors.province" class="field-error" role="alert">{{ errors.province }}</small></label>
      <label class="checkout-field" :class="{ 'has-error': errors.district }" for="shipping-district"><span>Distrito <b>*</b></span><select id="shipping-district" :value="modelValue.district" :disabled="!districts.length" :aria-invalid="!!errors.district" @change="update('district', $event.target.value)"><option value="">Selecciona un distrito</option><option v-for="district in districts" :key="district" :value="district">{{ district }}</option></select><small v-if="errors.district" class="field-error" role="alert">{{ errors.district }}</small></label>
      <label class="checkout-field checkout-field-wide" :class="{ 'has-error': errors.address }" for="shipping-street"><span>Dirección <b>*</b></span><input id="shipping-street" :value="modelValue.address" autocomplete="street-address" placeholder="Av., calle, número, interior" :aria-invalid="!!errors.address" @input="update('address', $event.target.value)"><small v-if="errors.address" class="field-error" role="alert">{{ errors.address }}</small></label>
      <label class="checkout-field checkout-field-wide" for="shipping-reference"><span>Referencia <small>(opcional)</small></span><input id="shipping-reference" :value="modelValue.reference" placeholder="Piso, color de fachada o punto cercano" @input="update('reference', $event.target.value)"></label>
    </div>
    <p class="location-note">Ubicaciones de demostración. Más adelante se cargarán desde el servicio de direcciones.</p>
  </section>
</template>
