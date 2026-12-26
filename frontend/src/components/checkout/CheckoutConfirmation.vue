<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useAppStore } from '../../stores/store'
import { dateForOrder, orderStatus } from '../../utils/accountOrders'

const { formatPrice } = useAppStore()
const props = defineProps({ order: { type: Object, required: true } })
const address = computed(() => props.order.entrega?.direccion)
const addressLabel = computed(() => address.value ? [address.value.direccion, address.value.distrito, address.value.provincia, address.value.departamento].filter(Boolean).join(', ') : 'Recojo en tienda')
const receiptLabel = computed(() => props.order.facturacion?.tipo === 'factura' ? 'Factura' : 'Boleta')
</script>

<template>
  <main class="checkout-confirmation page-wrap" aria-labelledby="confirmation-title">
    <section class="confirmation-card">
      <span class="confirmation-check" aria-hidden="true">✓</span>
      <span class="eyebrow">PEDIDO REGISTRADO</span>
      <h1 id="confirmation-title">Recibimos tu pedido</h1>
      <p class="confirmation-intro">El pedido está pendiente de pago. No se realizó ningún cobro.</p>
      <div class="confirmation-order-number"><span>Número de pedido</span><strong>{{ order.numero_orden }}</strong><small>{{ dateForOrder(order.created_at, { dateStyle: 'long', timeStyle: 'short' }) }}</small></div>
      <div class="confirmation-inline-data"><span>Estado</span><strong>{{ orderStatus(order).label }}</strong></div>
      <div class="confirmation-inline-data"><span>Pago</span><strong>Pendiente</strong></div>
    </section>
    <div class="confirmation-details">
      <section class="confirmation-panel"><span class="eyebrow">TU PEDIDO</span><h2>Productos</h2>
        <div class="confirmation-items"><article v-for="(item, index) in order.items" :key="`${item.variante_id}-${index}`" class="confirmation-item"><img v-if="item.imagen" :src="item.imagen" :alt="item.imagen_alt || item.nombre" loading="lazy"><div><strong>{{ item.nombre }}</strong><span>{{ item.etiqueta_variante }}</span><small>SKU: {{ item.sku }} · Cantidad: {{ item.cantidad }}</small></div><b>{{ formatPrice(item.subtotal) }}</b></article></div>
        <div class="confirmation-totals"><div><span>Subtotal</span><strong>{{ formatPrice(order.importes.subtotal) }}</strong></div><div v-if="order.importes.descuento"><span>Descuento</span><strong>−{{ formatPrice(order.importes.descuento) }}</strong></div><div><span>Envío</span><strong>{{ formatPrice(order.importes.envio) }}</strong></div><div v-if="order.importes.impuesto"><span>Impuesto</span><strong>{{ formatPrice(order.importes.impuesto) }}</strong></div><div class="confirmation-total"><span>Total</span><strong>{{ formatPrice(order.importes.total) }}</strong></div></div>
      </section>
      <div class="confirmation-side-panels">
        <section class="confirmation-panel"><span class="eyebrow">COMPRADOR Y FACTURACIÓN</span><h2>{{ order.comprador.nombre }}</h2><p>{{ order.comprador.email }}<br>{{ order.comprador.telefono }}</p><div class="confirmation-inline-data"><span>Comprobante</span><strong>{{ receiptLabel }}</strong></div><div class="confirmation-inline-data"><span>Documento</span><strong>{{ order.facturacion.documento }}</strong></div><div class="confirmation-inline-data"><span>Nombre</span><strong>{{ order.facturacion.nombre }}</strong></div><div v-if="order.facturacion.direccion" class="confirmation-inline-data"><span>Dirección fiscal</span><strong>{{ order.facturacion.direccion }}</strong></div></section>
        <section class="confirmation-panel"><span class="eyebrow">ENTREGA</span><h2>{{ order.entrega.metodo.nombre }}</h2><p>{{ addressLabel }}<template v-if="address"> <br>{{ address.nombre_destinatario }} · {{ address.telefono }}</template></p></section>
      </div>
    </div>
    <div class="confirmation-actions"><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Continuar comprando</RouterLink><RouterLink class="button button-outline" :to="{ name: 'account-order-detail', params: { orderNumber: order.numero_orden } }">Ver detalle del pedido</RouterLink></div>
  </main>
</template>
