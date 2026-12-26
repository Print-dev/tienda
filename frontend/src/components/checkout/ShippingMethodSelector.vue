<script setup>
import { useAppStore } from '../../stores/store'

const { formatPrice } = useAppStore()
defineProps({
  methods: { type: Array, default: () => [] },
  modelValue: { type: String, default: '' },
  selectedCost: { type: Number, default: null },
  error: { type: String, default: '' },
  loading: Boolean,
})
const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <section id="shipping-choice" class="checkout-section" aria-labelledby="shipping-method-title">
    <div class="checkout-section-heading"><span class="checkout-step">04</span><div><h2 id="shipping-method-title">Método de envío</h2><p>Elige cómo quieres recibir tus prendas.</p></div></div>
    <div class="choice-list" role="radiogroup" aria-label="Métodos de envío">
      <button v-for="method in methods" :key="method.id" class="choice-card shipping-choice" :class="{ 'is-selected': modelValue === String(method.id) }" type="button" role="radio" :aria-checked="modelValue === String(method.id)" :disabled="loading" @click="emit('update:modelValue', String(method.id))">
        <span class="choice-radio"></span><span class="choice-card-content"><strong>{{ method.nombre }}</strong><span>{{ method.tipo === 'pickup' ? 'Recojo en tienda' : 'Entrega a domicilio' }}</span><span v-if="method.dias_minimos_estimados && method.dias_maximos_estimados" class="choice-estimate">{{ method.dias_minimos_estimados }}–{{ method.dias_maximos_estimados }} días estimados</span></span><span class="choice-card-price">{{ modelValue === String(method.id) && selectedCost !== null ? formatPrice(selectedCost) : 'Selecciona para calcular' }}</span>
      </button>
    </div>
    <p v-if="!methods.length" class="location-note">No hay métodos de entrega disponibles en este momento.</p>
    <small v-if="error" class="field-error choice-error" role="alert">{{ error }}</small>
  </section>
</template>
