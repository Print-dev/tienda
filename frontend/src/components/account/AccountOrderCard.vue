<script setup>
import { RouterLink } from 'vue-router'
import { useAppStore } from '../../stores/store'
import { dateForOrder, orderQuantity, orderStatus, paymentLabel } from '../../utils/accountOrders'

const { formatPrice } = useAppStore()
defineProps({ order: { type: Object, required: true }, compact: Boolean })
</script>

<template>
  <article class="account-order-card" :class="{ 'is-compact': compact }">
    <div class="account-order-topline"><div><span class="account-order-number">{{ order.numero_orden }}</span><time :datetime="order.created_at">{{ dateForOrder(order.created_at) }}</time></div><span class="account-status-pill" :data-tone="orderStatus(order).tone">{{ orderStatus(order).label }}</span></div>
    <div class="account-order-summary-row"><div class="account-order-data"><span>{{ orderQuantity(order) }} {{ orderQuantity(order) === 1 ? 'producto' : 'productos' }}</span><span>{{ paymentLabel(order) }} · {{ order.metodo_envio }}</span></div><strong class="account-order-total">{{ formatPrice(order.total) }}</strong></div>
    <div class="account-order-bottom"><span>Pedido {{ order.numero_orden }}</span><div><RouterLink class="account-text-action" :to="{ name: 'account-order-detail', params: { orderNumber: order.numero_orden } }">Ver detalle <span aria-hidden="true">↗</span></RouterLink></div></div>
  </article>
</template>
