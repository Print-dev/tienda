<script setup>
import { useAppStore } from '../../stores/store'

const { formatPrice } = useAppStore()

defineProps({
  lines: { type: Array, default: () => [] },
  itemCount: { type: Number, default: 0 },
  subtotal: { type: Number, default: 0 },
  shipping: { type: Number, default: null },
  total: { type: Number, default: null },
  loading: Boolean,
  submitting: Boolean,
  isAuthenticated: Boolean,
})
const emit = defineEmits(['confirm'])
</script>

<template>
  <aside class="checkout-order-summary" aria-labelledby="order-summary-title">
    <div class="checkout-summary-heading"><div><span class="eyebrow">TU BOLSA</span><h2 id="order-summary-title">Resumen de productos</h2></div><span class="checkout-summary-count">{{ itemCount }}</span></div>
    <div class="checkout-summary-items">
      <article v-for="line in lines" :key="line.variantId" class="checkout-summary-item">
        <div class="checkout-summary-image"><img :src="line.image" :alt="line.imageAlt" loading="lazy"><span>{{ line.quantity }}</span></div>
        <div class="checkout-summary-item-copy"><strong>{{ line.name }}</strong><span>{{ line.label || 'Variante' }}</span><small>SKU: {{ line.sku }}</small><span class="checkout-summary-unit">{{ formatPrice(line.price) }} c/u</span></div>
        <b class="checkout-summary-line-total">{{ formatPrice(line.lineSubtotal) }}</b>
      </article>
    </div>
    <div class="checkout-totals">
      <div><span>Subtotal</span><strong>{{ formatPrice(subtotal) }}</strong></div>
      <div><span>Envío</span><strong>{{ shipping === null ? 'Selecciona un método' : formatPrice(shipping) }}</strong></div>
    </div>
    <div class="checkout-grand-total"><span>Total <small>PEN</small></span><strong>{{ total === null ? 'Por calcular' : formatPrice(total) }}</strong></div>
    <p class="checkout-price-note">Los importes se consultan en Laravel. La compra se registrará pendiente de pago.</p>
    <button class="button button-dark checkout-confirm-button" type="button" :disabled="loading || submitting || !lines.length" @click="emit('confirm')">
      <span>{{ submitting ? 'Registrando pedido…' : isAuthenticated ? 'Confirmar pedido' : 'Iniciar sesión para continuar' }}</span><span aria-hidden="true">→</span>
    </button>
    <p class="checkout-safe-note">Confirmar crea un pedido pendiente. No se realiza ningún cobro.</p>
  </aside>
</template>
