<script setup>
defineProps({ methods: { type: Array, required: true }, modelValue: { type: String, default: '' }, error: { type: String, default: '' } })
const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <section id="payment-choice" class="checkout-section" aria-labelledby="payment-method-title">
    <div class="checkout-section-heading"><span class="checkout-step">05</span><div><h2 id="payment-method-title">Método de pago</h2><p>Selecciona cómo realizarías el pago.</p></div></div>
    <div class="payment-options" role="radiogroup" aria-label="Métodos de pago">
      <button v-for="method in methods" :key="method.id" class="payment-option" :class="{ 'is-selected': modelValue === method.id }" type="button" role="radio" :aria-checked="modelValue === method.id" @click="emit('update:modelValue', method.id)">
        <span class="choice-radio"></span>
        <span class="payment-brand" :class="'payment-brand-' + method.icon" aria-hidden="true"><template v-if="method.icon === 'yape'">Yape</template><template v-else><b>VISA</b><b>MC</b></template></span>
        <span class="payment-option-copy"><strong>{{ method.name }}</strong><small>{{ method.description }}</small></span>
      </button>
    </div>
    <small v-if="error" class="field-error choice-error" role="alert">{{ error }}</small>
    <p class="payment-demo-note">Solo se registra tu selección para la demostración. No se solicitarán datos bancarios ni se realizará ningún cobro.</p>
  </section>
</template>
