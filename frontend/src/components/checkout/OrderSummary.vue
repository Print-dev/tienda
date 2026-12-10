<script setup>
import { useAppStore } from '../../stores/store'

const { formatPrice } = useAppStore()

defineProps({
  lines: { type: Array, default: () => [] },
  itemCount: { type: Number, default: 0 },
  originalSubtotal: { type: Number, default: 0 },
  discount: { type: Number, default: 0 },
  total: { type: Number, default: 0 },
  loading: Boolean,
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
      <div><span>Subtotal</span><strong>{{ formatPrice(originalSubtotal) }}</strong></div>
      <div v-if="discount > 0" class="checkout-total-discount"><span>Descuentos actuales</span><strong>−{{ formatPrice(discount) }}</strong></div>
      <div><span>Envío</span><strong>Por calcular</strong></div>
    </div>
    <div class="checkout-grand-total"><span>Total de productos <small>PEN</small></span><strong>{{ formatPrice(total) }}</strong></div>
    <p class="checkout-price-note">Precios y disponibilidad consultados en el catálogo. El envío se calculará posteriormente.</p>
    <button class="button button-dark checkout-confirm-button" type="button" :disabled="loading || !lines.length" @click="emit('confirm')">
      <span>{{ isAuthenticated ? 'Continuar con la compra' : 'Iniciar sesión para continuar' }}</span><span aria-hidden="true">→</span>
    </button>
    <p class="checkout-safe-note">La creación del pedido y el pago aún no están habilitados.</p>
  </aside>
</template>
