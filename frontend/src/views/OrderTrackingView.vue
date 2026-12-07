<script setup>
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useDemoOrders } from '../composables/useDemoOrders'
import { orderStatusStages } from '../data/checkoutDemo'
import { useAppStore } from '../stores/store.js'

const route = useRoute()
const { formatPrice } = useAppStore()
const { itemCount, favorites } = useShoppingBag()
const { orderByNumber } = useDemoOrders()
const order = computed(() => orderByNumber(String(route.params.orderNumber ?? '')))
const currentIndex = computed(() => Math.max(0, orderStatusStages.findIndex((stage) => stage.id === order.value?.status)))
const receiptName = computed(() => order.value?.invoice_type === 'factura' ? 'Factura' : 'Boleta de venta')
const fullAddress = computed(() => order.value ? [order.value.shipping_address, order.value.shipping_district, order.value.shipping_province, order.value.shipping_department].filter(Boolean).join(', ') : '')

function stageDate(id) {
  const event = order.value?.status_history?.find((item) => item.status === id)
  if (!event?.changed_at) return ''
  return new Intl.DateTimeFormat('es-PE', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(event.changed_at))
}

function dateLabel(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('es-PE', { dateStyle: 'long' }).format(new Date(value))
}

function onFavoriteRequest() {
  window.location.hash = 'prendas-sugeridas'
}
</script>

<template>
  <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="onFavoriteRequest" />
  <main class="tracking-page page-wrap">
    <nav class="checkout-breadcrumbs" aria-label="Migas de pan"><RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span>/</span><span>Seguimiento de pedido</span></nav>

    <section v-if="!order" class="tracking-not-found">
      <span class="eyebrow">SEGUIMIENTO DE DEMOSTRACIÓN</span>
      <h1>No encontramos ese pedido</h1>
      <p>Revisa el número ingresado. También puedes consultar este pedido de ejemplo para ver cómo funciona la línea de tiempo.</p>
      <div><RouterLink class="button button-dark" :to="{ name: 'tracking', params: { orderNumber: 'DEMO-2026-001' } }">Ver pedido de ejemplo</RouterLink><RouterLink class="text-link" :to="{ name: 'catalog' }">Volver a la tienda</RouterLink></div>
    </section>

    <template v-else>
      <header class="tracking-heading"><div><span class="eyebrow">ACTUALIZACIÓN DE TU PEDIDO</span><h1>Seguimiento</h1><p>Pedido <strong>{{ order.order_number }}</strong> · realizado el {{ dateLabel(order.created_at) }}</p></div><span class="tracking-demo-badge">Datos de demostración</span></header>
      <div class="tracking-layout">
        <div class="tracking-main-column">
          <section class="tracking-status-card" aria-labelledby="tracking-status-title">
            <span class="eyebrow">ESTADO ACTUAL</span><h2 id="tracking-status-title">{{ orderStatusStages[currentIndex]?.label }}</h2><p>{{ orderStatusStages[currentIndex]?.description }}</p>
            <div class="tracking-timeline" aria-label="Etapas del pedido">
              <article v-for="(stage, index) in orderStatusStages" :key="stage.id" class="tracking-stage" :class="{ 'is-complete': index < currentIndex || order.status === 'delivered', 'is-current': index === currentIndex && order.status !== 'delivered', 'is-pending': index > currentIndex }">
                <span class="tracking-stage-marker"><svg v-if="index < currentIndex || order.status === 'delivered'" viewBox="0 0 20 20" aria-hidden="true"><path d="m4 10 4 4 8-9" /></svg><span v-else>{{ String(index + 1).padStart(2, '0') }}</span></span>
                <span class="tracking-stage-copy"><strong>{{ stage.label }}</strong><small>{{ stage.description }}</small><time v-if="stageDate(stage.id)" :datetime="order.status_history.find(item => item.status === stage.id)?.changed_at">{{ stageDate(stage.id) }}</time><small v-else class="tracking-pending-label">Pendiente</small></span>
                <span v-if="index < orderStatusStages.length - 1" class="tracking-stage-line" aria-hidden="true"></span>
              </article>
            </div>
          </section>

          <section class="tracking-panel" aria-labelledby="tracking-shipment-title">
            <div class="tracking-panel-heading"><div><span class="eyebrow">ENTREGA</span><h2 id="tracking-shipment-title">Información del envío</h2></div><span class="tracking-shipping-icon" aria-hidden="true">↗</span></div>
            <div class="tracking-shipment-grid"><div><small>Método</small><strong>{{ order.shipping_method?.name ?? 'Por definir' }}</strong></div><div><small>Entrega estimada</small><strong>{{ order.shipping_method?.estimated_days_min }}–{{ order.shipping_method?.estimated_days_max }} días hábiles</strong></div><div class="tracking-address"><small>Dirección</small><strong>{{ fullAddress }}</strong><span>{{ order.shipping_name }} · {{ order.shipping_phone }}</span></div></div>
            <div v-if="order.shipment" class="tracking-carrier"><span class="tracking-carrier-icon" aria-hidden="true">✓</span><div><small>Transportista de demostración</small><strong>{{ order.shipment.carrier }}</strong><span>Número de seguimiento: <b>{{ order.shipment.tracking_number }}</b></span></div></div>
            <div v-else class="tracking-carrier tracking-carrier-pending"><span class="tracking-carrier-icon" aria-hidden="true">…</span><div><strong>Aún no se asigna transportista ni código de seguimiento</strong><span>La información aparecerá aquí cuando el pedido avance en la demostración.</span></div></div>
            <p class="tracking-demo-note">La información de transporte es local y simulada. No existe conexión con un transportista.</p>
          </section>
        </div>

        <aside class="tracking-order-card">
          <span class="eyebrow">RESUMEN DEL PEDIDO</span>
          <div class="tracking-order-lines"><article v-for="item in order.items" :key="item.product_id + item.sku" class="tracking-order-line"><img :src="item.image" :alt="item.image_alt" loading="lazy"><div><strong>{{ item.name }}</strong><span>{{ item.size || 'Única' }} · {{ item.color }} · x{{ item.quantity }}</span><small>SKU: {{ item.sku }}</small></div><b>{{ formatPrice(item.subtotal) }}</b></article></div>
          <div class="tracking-order-meta"><span>Comprobante</span><strong>{{ receiptName }}</strong></div>
          <div class="tracking-order-totals"><div><span>Subtotal</span><strong>{{ formatPrice(order.subtotal) }}</strong></div><div v-if="order.discount_total"><span>Descuentos</span><strong>−{{ formatPrice(order.discount_total) }}</strong></div><div><span>Envío</span><strong>{{ formatPrice(order.shipping_total) }}</strong></div><div class="tracking-grand-total"><span>Total</span><strong>{{ formatPrice(order.grand_total) }}</strong></div></div>
          <RouterLink class="button button-outline tracking-catalog-link" :to="{ name: 'catalog' }">Seguir explorando</RouterLink>
        </aside>
      </div>
    </template>
  </main>
</template>
