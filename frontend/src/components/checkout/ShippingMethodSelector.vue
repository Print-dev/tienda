<script setup>
import { useAppStore } from '../../stores/store'

const { formatPrice } = useAppStore()
defineProps({ methods: { type: Array, required: true }, modelValue: { type: String, default: '' }, error: { type: String, default: '' } })
const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <section id="shipping-choice" class="checkout-section" aria-labelledby="shipping-method-title">
    <div class="checkout-section-heading"><span class="checkout-step">04</span><div><h2 id="shipping-method-title">Método de envío</h2><p>Elige cómo quieres recibir tus prendas.</p></div></div>
    <div class="choice-list" role="radiogroup" aria-label="Métodos de envío">
      <button v-for="method in methods" :key="method.id" class="choice-card shipping-choice" :class="{ 'is-selected': modelValue === method.id, 'is-disabled': !method.isActive }" type="button" role="radio" :aria-checked="modelValue === method.id" :disabled="!method.isActive" @click="emit('update:modelValue', method.id)">
        <span class="choice-radio"></span><span class="choice-card-content"><strong>{{ method.name }} <small v-if="!method.isActive">PRONTO</small></strong><span>{{ method.description }}</span><span v-if="method.isActive" class="choice-estimate">{{ method.estimatedDaysMin }}–{{ method.estimatedDaysMax }} días hábiles</span></span><span class="choice-card-price">{{ method.isActive ? formatPrice(method.baseCost) : '—' }}</span>
      </button>
    </div>
    <small v-if="error" class="field-error choice-error" role="alert">{{ error }}</small>
  </section>
</template>
