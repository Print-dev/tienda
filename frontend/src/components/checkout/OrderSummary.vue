<script setup>
import { computed } from 'vue'
import { useAppStore } from '../../stores/store'

const { formatPrice } = useAppStore()

const props = defineProps({
  lines: { type: Array, default: () => [] },
  subtotal: { type: Number, default: 0 },
  coupon: { type: Object, default: null },
  couponDiscount: { type: Number, default: 0 },
  shippingMethod: { type: Object, default: null },
  shippingDiscount: { type: Number, default: 0 },
  shippingTotal: { type: Number, default: 0 },
  taxTotal: { type: Number, default: 0 },
  total: { type: Number, default: 0 },
  invoiceType: { type: String, default: 'boleta' },
  paymentMethod: { type: Object, default: null },
  loading: Boolean,
})
const emit = defineEmits(['confirm'])
const productDiscount = computed(() => props.lines.reduce((sum, line) => {
  const regularPrice = Number(line.previousPrice)
  const salePrice = Number(line.price)
  return regularPrice > salePrice ? sum + (regularPrice - salePrice) * line.quantity : sum
}, 0))
const originalSubtotal = computed(() => props.subtotal + productDiscount.value)
const couponLabel = computed(() => props.coupon?.type === 'percentage'
  ? `Cupón ${props.coupon.code} (${props.coupon.value}%)`
  : props.coupon?.type === 'fixed' ? `Cupón ${props.coupon.code}` : `Cupón ${props.coupon?.code ?? ''}`)
</script>

<template>
  <aside class="checkout-order-summary" aria-labelledby="order-summary-title">
    <div class="checkout-summary-heading"><div><span class="eyebrow">TU PEDIDO</span><h2 id="order-summary-title">Resumen de compra</h2></div><span class="checkout-summary-count">{{ lines.reduce((sum, line) => sum + line.quantity, 0) }}</span></div>
    <div class="checkout-summary-items">
      <article v-for="line in lines" :key="line.id + '-' + line.sku" class="checkout-summary-item">
        <div class="checkout-summary-image"><img :src="line.image" :alt="line.imageAlt" loading="lazy"><span>{{ line.quantity }}</span></div>
        <div class="checkout-summary-item-copy"><strong>{{ line.name }}</strong><span>{{ line.size || 'Única' }} · {{ line.color }}</span><small>SKU: {{ line.sku }}</small><span class="checkout-summary-unit">{{ formatPrice(line.price) }} c/u</span></div>
        <b class="checkout-summary-line-total">{{ formatPrice(line.price * line.quantity) }}</b>
      </article>
    </div>
    <div class="checkout-summary-meta"><span>Comprobante</span><strong>{{ invoiceType === 'boleta' ? 'Boleta de venta' : 'Factura' }}</strong></div>
    <div v-if="paymentMethod" class="checkout-summary-meta"><span>Pago</span><strong>{{ paymentMethod.name }}</strong></div>
    <div class="checkout-totals">
      <div><span>Subtotal</span><strong>{{ formatPrice(originalSubtotal) }}</strong></div>
      <div v-if="productDiscount > 0" class="checkout-total-discount"><span>Descuentos de productos</span><strong>−{{ formatPrice(productDiscount) }}</strong></div>
      <div v-if="coupon && coupon.type !== 'free_shipping'"><span>{{ couponLabel }}</span><strong>−{{ formatPrice(couponDiscount) }}</strong></div>
      <div v-if="shippingMethod"><span>{{ shippingMethod.name }}</span><strong>{{ formatPrice(shippingMethod.baseCost) }}</strong></div>
      <div v-if="shippingDiscount > 0" class="checkout-total-discount"><span>Envío gratis · {{ coupon?.code }}</span><strong>−{{ formatPrice(shippingDiscount) }}</strong></div>
      <div v-else-if="!shippingMethod"><span>Envío</span><strong>Por elegir</strong></div>
      <div class="checkout-tax-row"><span>Impuestos adicionales</span><strong>{{ formatPrice(taxTotal) }}</strong></div>
    </div>
    <div class="checkout-grand-total"><span>Total <small>PEN</small></span><strong>{{ formatPrice(total) }}</strong></div>
    <p class="checkout-price-note">Precios en soles. Los descuentos de producto reflejan los precios de demostración.</p>
    <button class="button button-dark checkout-confirm-button" type="button" :disabled="loading || !lines.length" @click="emit('confirm')"><span>{{ loading ? 'Procesando tu compra…' : 'Confirmar compra' }}</span><span v-if="!loading" aria-hidden="true">→</span><span v-else class="checkout-button-spinner" aria-hidden="true"></span></button>
    <p class="checkout-safe-note"><span aria-hidden="true">✓</span> No se realizará ningún cobro real.</p>
  </aside>
</template>
