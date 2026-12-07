<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useAppStore } from '../../stores/store'

const { formatPrice } = useAppStore()
const props = defineProps({ order: { type: Object, required: true } })
const receiptLabel = computed(() => props.order.invoice_type === 'boleta' ? 'Boleta de venta' : 'Factura')
const paymentLabel = computed(() => props.order.payment?.method === 'yape' ? 'Yape' : 'Tarjeta de crédito o débito')
const addressLabel = computed(() => [props.order.shipping_address, props.order.shipping_district, props.order.shipping_province, props.order.shipping_department].filter(Boolean).join(', '))
const createdLabel = computed(() => new Intl.DateTimeFormat('es-PE', { dateStyle: 'long', timeStyle: 'short' }).format(new Date(props.order.created_at)))
</script>

<template>
  <main class="checkout-confirmation page-wrap" aria-labelledby="confirmation-title">
    <section class="confirmation-card">
      <span class="confirmation-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7" /></svg></span>
      <span class="eyebrow">COMPRA DE DEMOSTRACIÓN</span>
      <h1 id="confirmation-title">¡Gracias por tu compra!</h1>
      <p class="confirmation-intro">Tu pedido quedó registrado en esta demostración. No se realizó ningún cobro ni se emitió un comprobante real.</p>
      <div class="confirmation-order-number"><span>Número de pedido</span><strong>{{ order.order_number }}</strong><small>{{ createdLabel }}</small></div>
      <div class="confirmation-email-note"><span aria-hidden="true">✉</span><p>En una compra real, recibirías un correo con los detalles de tu pedido y envío. <small>Este mensaje es informativo; no enviamos ningún correo.</small></p></div>
    </section>

    <div class="confirmation-details">
      <section class="confirmation-panel">
        <span class="eyebrow">TU PEDIDO</span><h2>Productos</h2>
        <div class="confirmation-items">
          <article v-for="item in order.items" :key="item.product_id + '-' + item.sku" class="confirmation-item">
            <img :src="item.image" :alt="item.image_alt" loading="lazy">
            <div><strong>{{ item.name }}</strong><span>Talla {{ item.size || 'Única' }} · {{ item.color }}</span><small>SKU: {{ item.sku }} · Cantidad: {{ item.quantity }}</small></div>
            <b>{{ formatPrice(item.subtotal) }}</b>
          </article>
        </div>
        <div class="confirmation-totals">
          <div><span>Subtotal</span><strong>{{ formatPrice(order.subtotal) }}</strong></div>
          <div v-if="order.discount_total > 0"><span>Descuentos</span><strong>−{{ formatPrice(order.discount_total) }}</strong></div>
          <div v-if="order.coupon_code"><span>Cupón aplicado</span><strong>{{ order.coupon_code }}</strong></div>
          <div><span>Envío</span><strong>{{ formatPrice(order.shipping_total) }}</strong></div>
          <div><span>Impuestos adicionales</span><strong>{{ formatPrice(order.tax_total) }}</strong></div>
          <div class="confirmation-total"><span>Total</span><strong>{{ formatPrice(order.grand_total) }}</strong></div>
        </div>
      </section>

      <div class="confirmation-side-panels">
        <section class="confirmation-panel"><span class="eyebrow">COMPRADOR</span><h2>{{ order.buyer.firstName }} {{ order.buyer.lastName }}</h2><p>{{ order.buyer.email }}<br>{{ order.buyer.phone }}</p><div class="confirmation-inline-data"><span>Comprobante</span><strong>{{ receiptLabel }}</strong></div><div class="confirmation-inline-data"><span>{{ order.invoice_type === 'boleta' ? 'DNI' : 'RUC' }}</span><strong>{{ order.billing_document }}</strong></div><div class="confirmation-inline-data"><span>{{ order.invoice_type === 'boleta' ? 'Titular' : 'Razón social' }}</span><strong>{{ order.billing_name }}</strong></div><div v-if="order.billing_address" class="confirmation-inline-data"><span>Dirección fiscal</span><strong>{{ order.billing_address }}</strong></div></section>
        <section class="confirmation-panel"><span class="eyebrow">ENTREGA</span><h2>{{ order.shipping_method.name }}</h2><p>{{ addressLabel }}<br>{{ order.shipping_name }} · {{ order.shipping_phone }}</p><div class="confirmation-inline-data"><span>Tiempo estimado</span><strong>{{ order.shipping_method.estimated_days_min }}–{{ order.shipping_method.estimated_days_max }} días hábiles</strong></div><div class="confirmation-inline-data"><span>Pago seleccionado</span><strong>{{ paymentLabel }}</strong></div></section>
      </div>
    </div>

    <div class="confirmation-actions"><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Continuar comprando</RouterLink><RouterLink class="button button-outline" :to="{ name: 'tracking', params: { orderNumber: order.order_number } }">Consultar estado del pedido</RouterLink></div>
  </main>
</template>
