<script setup>
defineProps({ code: { type: String, default: '' }, applied: { type: Object, default: null }, message: { type: String, default: '' }, status: { type: String, default: '' }, disabled: Boolean })
const emit = defineEmits(['update:code', 'apply', 'remove'])
</script>

<template>
  <section class="checkout-section checkout-coupon-section" aria-labelledby="coupon-title">
    <div class="checkout-section-heading"><span class="checkout-step">06</span><div><h2 id="coupon-title">Código de descuento</h2><p>Prueba un cupón de demostración.</p></div></div>
    <div v-if="!applied" class="coupon-entry">
      <label class="sr-only" for="coupon-code">Código de descuento</label><input id="coupon-code" :value="code" type="text" autocomplete="off" placeholder="Ej. NOMA10" :disabled="disabled" @input="emit('update:code', $event.target.value)">
      <button class="button button-outline" type="button" :disabled="disabled || !code.trim()" @click="emit('apply')">Aplicar</button>
    </div>
    <div v-else class="coupon-applied"><span class="coupon-applied-icon" aria-hidden="true">✓</span><span><strong>{{ applied.code }}</strong><small>{{ applied.type === 'percentage' ? `${applied.value}% de descuento` : applied.type === 'fixed' ? `Ahorro de S/ ${applied.value}` : 'Envío gratis' }}</small></span><button type="button" aria-label="Retirar cupón" @click="emit('remove')">Retirar</button></div>
    <p v-if="message" class="coupon-feedback" :class="'is-' + status" role="status">{{ message }}</p>
    <p v-else-if="!applied" class="coupon-examples">Prueba: <button type="button" @click="emit('update:code', 'NOMA10')">NOMA10</button><span>·</span><button type="button" @click="emit('update:code', 'NOMA20')">NOMA20</button><span>·</span><button type="button" @click="emit('update:code', 'ENVIOFREE')">ENVIOFREE</button></p>
  </section>
</template>
