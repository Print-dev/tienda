<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import { useShoppingBag } from '../../composables/useShoppingBag'
import { useDemoOrders } from '../../composables/useDemoOrders'
import { useAppStore } from '../../stores/store.js'
import { dateForOrder, orderStatus, paymentLabel } from '../../utils/accountOrders'

const route = useRoute()
const router = useRouter()
const appStore = useAppStore()
const { formatPrice } = appStore
const { orderByNumber } = useDemoOrders()
const { add } = useShoppingBag()
const order = computed(() => orderByNumber(String(route.params.orderNumber ?? '')))
const reorderMessage = ref('')
const receiptLabel = computed(() => order.value?.invoice_type === 'factura' ? 'Factura' : 'Boleta de venta')
const addressText = computed(() => order.value ? [order.value.shipping_address, order.value.shipping_district, order.value.shipping_province, order.value.shipping_department].filter(Boolean).join(', ') : '')
const paymentState = computed(() => {
  if (order.value?.payment?.status === 'paid') return 'Confirmado en datos de demostración'
  if (order.value?.payment?.status === 'cancelled') return 'Cancelado en datos de demostración'
  if (order.value?.payment?.status === 'pending') return 'Pendiente'
  return 'Selección de demostración'
})

function reorder() {
  const restored = (order.value?.items ?? []).reduce((count, item) => {
    const product = appStore.productos.items.find((entry) => entry.id === item.product_id)
    if (!product) return count
    add({ ...product, color: item.color || product.color, size: item.size }, item.quantity, item.sku || product.sku)
    return count + item.quantity
  }, 0)
  if (!restored) {
    reorderMessage.value = 'No se encontraron productos disponibles para volver a agregar.'
    return
  }
  router.push({ name: 'cart' })
}
</script>

<template>
  <div class="account-order-detail-page">
    <template v-if="order">
      <AccountPageHeading :title="`Pedido ${order.order_number}`" :description="`Realizado el ${dateForOrder(order.created_at, { dateStyle: 'long' })}.`" :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis pedidos', to: { name: 'account-orders' } }, { label: order.order_number }]" />
      <div class="account-order-detail-top"><span class="account-status-pill" :data-tone="orderStatus(order).tone">{{ orderStatus(order).label }}</span><span class="account-order-detail-date">{{ order.invoice_type === 'factura' ? 'Factura' : 'Boleta de venta' }} · {{ order.items.reduce((sum, item) => sum + item.quantity, 0) }} productos</span><div><RouterLink v-if="order.status !== 'cancelled'" class="button button-outline" :to="{ name: 'tracking', params: { orderNumber: order.order_number } }">Consultar seguimiento</RouterLink><button class="button button-dark" type="button" @click="reorder">Volver a comprar</button></div></div>
      <p v-if="reorderMessage" class="account-form-alert" role="status">{{ reorderMessage }}</p>
      <div class="account-order-detail-layout">
        <div class="account-order-detail-main">
          <section class="account-panel"><div class="account-panel-heading"><div><span class="eyebrow">TU COMPRA</span><h2>Productos</h2></div></div><div class="account-detail-items"><article v-for="item in order.items" :key="item.product_id + item.sku" class="account-detail-item"><img :src="item.image" :alt="item.image_alt" loading="lazy"><div><strong>{{ item.name }}</strong><span>Talla {{ item.size || 'Única' }} · {{ item.color }}</span><small>SKU: {{ item.sku }} · Cantidad: {{ item.quantity }}</small></div><span>{{ formatPrice(item.price) }} c/u</span><strong>{{ formatPrice(item.subtotal) }}</strong></article></div></section>
          <section class="account-panel"><div class="account-panel-heading"><div><span class="eyebrow">ENTREGA</span><h2>{{ order.shipping_method?.name }}</h2></div></div><div class="account-detail-information"><div><span>Destinatario</span><strong>{{ order.shipping_name }}</strong></div><div><span>Celular</span><strong>{{ order.shipping_phone }}</strong></div><div><span>Dirección</span><strong>{{ addressText }}</strong></div><div v-if="order.shipping_reference"><span>Referencia</span><strong>{{ order.shipping_reference }}</strong></div><div><span>Entrega estimada</span><strong>{{ order.shipping_method?.estimated_days_min }}–{{ order.shipping_method?.estimated_days_max }} días hábiles</strong></div></div></section>
          <section class="account-panel"><div class="account-panel-heading"><div><span class="eyebrow">PAGO Y COMPROBANTE</span><h2>{{ paymentLabel(order) }}</h2></div></div><div class="account-detail-information"><div><span>Estado del pago</span><strong>{{ paymentState }}</strong></div><div><span>Importe registrado</span><strong>{{ formatPrice(order.payment?.amount ?? order.grand_total) }}</strong></div><div><span>Comprobante</span><strong>{{ receiptLabel }}</strong></div><div><span>{{ order.invoice_type === 'factura' ? 'Razón social' : 'Titular' }}</span><strong>{{ order.billing_name }}</strong></div><div><span>{{ order.invoice_type === 'factura' ? 'RUC' : 'DNI' }}</span><strong>{{ order.billing_document }}</strong></div><div v-if="order.billing_address"><span>Dirección fiscal</span><strong>{{ order.billing_address }}</strong></div></div><p class="account-data-caption">Información informativa de demostración. No se emitió un comprobante tributario.</p></section>
        </div>
        <aside class="account-panel account-order-financial"><span class="eyebrow">RESUMEN DE IMPORTES</span><div><span>Subtotal</span><strong>{{ formatPrice(order.subtotal) }}</strong></div><div v-if="order.discount_total"><span>Descuentos</span><strong>−{{ formatPrice(order.discount_total) }}</strong></div><div><span>Envío</span><strong>{{ formatPrice(order.shipping_total) }}</strong></div><div v-if="order.tax_total"><span>Impuestos</span><strong>{{ formatPrice(order.tax_total) }}</strong></div><div class="account-financial-total"><span>Total</span><strong>{{ formatPrice(order.grand_total) }}</strong></div><RouterLink v-if="order.status !== 'cancelled'" class="account-text-action" :to="{ name: 'tracking', params: { orderNumber: order.order_number } }">Ver línea de tiempo <span aria-hidden="true">↗</span></RouterLink><RouterLink class="account-order-back" :to="{ name: 'account-orders' }">← Volver a mis pedidos</RouterLink></aside>
      </div>
    </template>
    <section v-else class="account-empty-state"><span class="eyebrow">DETALLE DEL PEDIDO</span><h2>No encontramos esta compra</h2><p>Revisa el número del pedido o vuelve a tu historial.</p><RouterLink class="button button-dark" :to="{ name: 'account-orders' }">Ver mis pedidos</RouterLink></section>
  </div>
</template>
