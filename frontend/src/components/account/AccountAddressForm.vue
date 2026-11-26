<script setup>
import { computed } from 'vue'

const props = defineProps({ modelValue: { type: Object, required: true }, errors: { type: Object, default: () => ({}) }, locations: { type: Object, required: true } })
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
  <div class="account-form-grid">
    <label class="account-field" :class="{ 'has-error': errors.label }" for="address-label"><span>Etiqueta</span><select id="address-label" :value="modelValue.label" @change="update('label', $event.target.value)"><option value="">Elige una etiqueta</option><option>Casa</option><option>Trabajo</option><option>Otra</option></select><small v-if="errors.label" class="field-error" role="alert">{{ errors.label }}</small></label>
    <label class="account-field" :class="{ 'has-error': errors.recipient }" for="address-recipient"><span>Nombre del destinatario</span><input id="address-recipient" :value="modelValue.recipient" autocomplete="name" @input="update('recipient', $event.target.value)"><small v-if="errors.recipient" class="field-error" role="alert">{{ errors.recipient }}</small></label>
    <label class="account-field" :class="{ 'has-error': errors.phone }" for="address-phone"><span>Celular de contacto</span><input id="address-phone" :value="modelValue.phone" type="tel" maxlength="9" inputmode="numeric" autocomplete="tel-national" @input="update('phone', $event.target.value.replace(/\D/g, ''))"><small v-if="errors.phone" class="field-error" role="alert">{{ errors.phone }}</small></label>
    <label class="account-field" :class="{ 'has-error': errors.department }" for="address-department"><span>Departamento</span><select id="address-department" :value="modelValue.department" @change="selectDepartment($event.target.value)"><option value="">Selecciona un departamento</option><option v-for="department in Object.keys(locations)" :key="department">{{ department }}</option></select><small v-if="errors.department" class="field-error" role="alert">{{ errors.department }}</small></label>
    <label class="account-field" :class="{ 'has-error': errors.province }" for="address-province"><span>Provincia</span><select id="address-province" :value="modelValue.province" :disabled="!provinces.length" @change="selectProvince($event.target.value)"><option value="">Selecciona una provincia</option><option v-for="province in provinces" :key="province">{{ province }}</option></select><small v-if="errors.province" class="field-error" role="alert">{{ errors.province }}</small></label>
    <label class="account-field" :class="{ 'has-error': errors.district }" for="address-district"><span>Distrito</span><select id="address-district" :value="modelValue.district" :disabled="!districts.length" @change="update('district', $event.target.value)"><option value="">Selecciona un distrito</option><option v-for="district in districts" :key="district">{{ district }}</option></select><small v-if="errors.district" class="field-error" role="alert">{{ errors.district }}</small></label>
    <label class="account-field account-field-wide" :class="{ 'has-error': errors.address }" for="address-street"><span>Dirección</span><input id="address-street" :value="modelValue.address" autocomplete="street-address" placeholder="Av., calle, número e interior" @input="update('address', $event.target.value)"><small v-if="errors.address" class="field-error" role="alert">{{ errors.address }}</small></label>
    <label class="account-field account-field-wide" for="address-reference"><span>Referencia <small>(opcional)</small></span><input id="address-reference" :value="modelValue.reference" placeholder="Piso, fachada o punto cercano" @input="update('reference', $event.target.value)"></label>
    <label class="account-check account-default-check"><input type="checkbox" :checked="modelValue.isDefault" @change="update('isDefault', $event.target.checked)"><span>Usar como dirección principal</span></label>
  </div>
</template>
