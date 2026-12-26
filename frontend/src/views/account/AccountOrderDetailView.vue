<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import { getOrder } from '../../services/orders'
import { dateForOrder, orderStatus, paymentLabel } from '../../utils/accountOrders'
import { useAppStore } from '../../stores/store.js'

const route = useRoute()
const { formatPrice } = useAppStore()
const order = ref(null)
const loading = ref(true)
const error = ref('')
const receiptLabel = computed(() => order.value?.facturacion?.tipo === 'factura' ? 'Factura' : 'Boleta')
const deliveryAddress = computed(() => order.value?.entrega?.direccion)
const addressText = computed(() => deliveryAddress.value ? [deliveryAddress.value.direccion, deliveryAddress.value.distrito, deliveryAddress.value.provincia, deliveryAddress.value.departamento].filter(Boolean).join(', ') : 'Recojo en tienda')

onMounted(async () => {
  try {
    const { data } = await getOrder(String(route.params.orderNumber))
    order.value = data.data
  } catch (requestError) {
    error.value = requestError.response?.status === 404 ? 'No encontramos este pedido en tu cuenta.' : 'No se pudo cargar el detalle del pedido.'
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="account-order-detail-page">
    <section v-if="loading" class="account-empty-state" role="status">Cargando detalle del pedido…</section>
    <section v-else-if="error" class="account-empty-state"><span class="eyebrow">DETALLE DEL PEDIDO</span><h2>No se pudo cargar el pedido</h2><p>{{ error }}</p><RouterLink class="button button-dark" :to="{ name: 'account-orders' }">Volver a mis pedidos</RouterLink></section>
    <template v-else-if="order">
      <AccountPageHeading :title="`Pedido ${order.numero_orden}`" :description="`Realizado el ${dateForOrder(order.created_at, { dateStyle: 'long' })}.`" :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis pedidos', to: { name: 'account-orders' } }, { label: order.numero_orden }]" />
      <div class="account-order-detail-top"><span class="account-status-pill" :data-tone="orderStatus(order).tone">{{ orderStatus(order).label }}</span><span class="account-order-detail-date">{{ receiptLabel }} · {{ order.items.length }} productos</span></div>
      <div class="account-order-detail-layout">
        <div class="account-order-detail-main">
          <section class="account-panel"><div class="account-panel-heading"><div><span class="eyebrow">TU COMPRA</span><h2>Productos</h2></div></div><div class="account-detail-items"><article v-for="(item, index) in order.items" :key="`${item.variante_id}-${index}`" class="account-detail-item"><img v-if="item.imagen" :src="item.imagen" :alt="item.imagen_alt || item.nombre" loading="lazy"><div><strong>{{ item.nombre }}</strong><span>{{ item.etiqueta_variante }}</span><small>SKU: {{ item.sku }} · Cantidad: {{ item.cantidad }}</small></div><span>{{ formatPrice(item.precio_unitario) }} c/u</span><strong>{{ formatPrice(item.subtotal) }}</strong></article></div></section>
          <section class="account-panel"><div class="account-panel-heading"><div><span class="eyebrow">ENTREGA</span><h2>{{ order.entrega.metodo.nombre }}</h2></div></div><div class="account-detail-information"><template v-if="deliveryAddress"><div><span>Destinatario</span><strong>{{ deliveryAddress.nombre_destinatario }}</strong></div><div><span>Celular</span><strong>{{ deliveryAddress.telefono }}</strong></div></template><div><span>Dirección</span><strong>{{ addressText }}</strong></div><div v-if="deliveryAddress?.referencia"><span>Referencia</span><strong>{{ deliveryAddress.referencia }}</strong></div></div></section>
          <section class="account-panel"><div class="account-panel-heading"><div><span class="eyebrow">COMPRADOR Y FACTURACIÓN</span><h2>{{ order.comprador.nombre }}</h2></div></div><div class="account-detail-information"><div><span>Correo</span><strong>{{ order.comprador.email }}</strong></div><div><span>Teléfono</span><strong>{{ order.comprador.telefono }}</strong></div><div><span>Estado del pago</span><strong>{{ paymentLabel(order) }}</strong></div><div><span>Comprobante</span><strong>{{ receiptLabel }}</strong></div><div><span>{{ receiptLabel === 'Factura' ? 'Razón social' : 'Titular' }}</span><strong>{{ order.facturacion.nombre }}</strong></div><div><span>Documento</span><strong>{{ order.facturacion.documento }}</strong></div><div v-if="order.facturacion.direccion"><span>Dirección fiscal</span><strong>{{ order.facturacion.direccion }}</strong></div></div><p class="account-data-caption">El pedido está pendiente de pago. Esta etapa no procesa pagos ni emite comprobantes electrónicos.</p></section>
        </div>
        <aside class="account-panel account-order-financial"><span class="eyebrow">RESUMEN DE IMPORTES</span><div><span>Subtotal</span><strong>{{ formatPrice(order.importes.subtotal) }}</strong></div><div v-if="order.importes.descuento"><span>Descuento</span><strong>−{{ formatPrice(order.importes.descuento) }}</strong></div><div><span>Envío</span><strong>{{ formatPrice(order.importes.envio) }}</strong></div><div v-if="order.importes.impuesto"><span>Impuesto</span><strong>{{ formatPrice(order.importes.impuesto) }}</strong></div><div class="account-financial-total"><span>Total</span><strong>{{ formatPrice(order.importes.total) }}</strong></div><RouterLink class="account-order-back" :to="{ name: 'account-orders' }">← Volver a mis pedidos</RouterLink></aside>
      </div>
    </template>
  </div>
</template>
