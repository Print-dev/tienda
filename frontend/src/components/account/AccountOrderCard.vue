<script setup>
import { RouterLink } from 'vue-router'
import { useAppStore } from '../../stores/store'
import { dateForOrder, orderQuantity, orderStatus, paymentLabel } from '../../utils/accountOrders'

const { formatPrice } = useAppStore()
defineProps({ order: { type: Object, required: true }, compact: Boolean })
</script>

<template>
  <article class="account-order-card" :class="{ 'is-compact': compact }">
    <div class="account-order-topline"><div><span class="account-order-number">{{ order.order_number }}</span><time :datetime="order.created_at">{{ dateForOrder(order.created_at) }}</time></div><span class="account-status-pill" :data-tone="orderStatus(order).tone">{{ orderStatus(order).label }}</span></div>
    <div class="account-order-summary-row"><div class="account-order-thumbnails"><img v-for="item in order.items.slice(0, 3)" :key="item.product_id + item.sku" :src="item.image" :alt="item.image_alt" loading="lazy"><span v-if="order.items.length > 3">+{{ order.items.length - 3 }}</span></div><div class="account-order-data"><span>{{ orderQuantity(order) }} {{ orderQuantity(order) === 1 ? 'producto' : 'productos' }}</span><span>{{ paymentLabel(order) }} · {{ order.shipping_method?.name }}</span></div><strong class="account-order-total">{{ formatPrice(order.grand_total) }}</strong></div>
    <div class="account-order-bottom"><span>{{ order.invoice_type === 'factura' ? 'Factura' : 'Boleta de venta' }}</span><div><RouterLink class="account-text-action" :to="{ name: 'account-order-detail', params: { orderNumber: order.order_number } }">Ver detalle <span aria-hidden="true">↗</span></RouterLink><RouterLink v-if="order.status !== 'cancelled'" class="account-text-action" :to="{ name: 'tracking', params: { orderNumber: order.order_number } }">Seguimiento</RouterLink></div></div>
  </article>
</template>
