<script setup>
import { computed, ref } from 'vue'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import AccountOrderCard from '../../components/account/AccountOrderCard.vue'
import { useDemoAccount } from '../../composables/useDemoAccount'
import { useDemoOrders } from '../../composables/useDemoOrders'
import { orderFilters, orderMatchesFilter } from '../../utils/accountOrders'

const { currentUser } = useDemoAccount()
const { ordersForCustomer } = useDemoOrders()
const activeFilter = ref('all')
const search = ref('')
const sortOrder = ref('newest')
const customerOrders = computed(() => ordersForCustomer(currentUser.value.email))
const shownOrders = computed(() => {
  const query = search.value.trim().toLocaleLowerCase('es')
  return customerOrders.value
    .filter((order) => orderMatchesFilter(order, activeFilter.value))
    .filter((order) => !query || order.order_number.toLocaleLowerCase('es').includes(query))
    .sort((a, b) => sortOrder.value === 'newest' ? new Date(b.created_at) - new Date(a.created_at) : new Date(a.created_at) - new Date(b.created_at))
})
</script>

<template>
  <div class="account-orders-page">
    <AccountPageHeading title="Mis pedidos" description="Sigue tus compras y revisa el detalle de cada pedido." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis pedidos' }]" />
    <div class="account-order-tools">
      <label class="account-order-search" for="order-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/></svg><input id="order-search" v-model="search" type="search" placeholder="Buscar por número de pedido"></label>
      <label class="account-order-sort" for="order-sort"><span>Ordenar</span><select id="order-sort" v-model="sortOrder"><option value="newest">Más recientes</option><option value="oldest">Más antiguos</option></select></label>
    </div>
    <div class="account-order-filters" role="tablist" aria-label="Filtrar pedidos">
      <button v-for="filter in orderFilters" :key="filter.id" type="button" role="tab" :aria-selected="activeFilter === filter.id" :class="{ 'is-active': activeFilter === filter.id }" @click="activeFilter = filter.id">{{ filter.label }}<span>{{ customerOrders.filter((order) => orderMatchesFilter(order, filter.id)).length }}</span></button>
    </div>
    <div v-if="shownOrders.length" class="account-order-list account-orders-list"><AccountOrderCard v-for="order in shownOrders" :key="order.order_number" :order="order" /></div>
    <section v-else class="account-empty-state account-order-empty"><span class="account-empty-symbol" aria-hidden="true">⌕</span><h2>{{ customerOrders.length ? 'No encontramos pedidos' : 'Aún no tienes pedidos' }}</h2><p>{{ customerOrders.length ? 'Prueba otro filtro o busca con otro número de pedido.' : 'Cuando realices una compra, aparecerá en este espacio.' }}</p><button v-if="search || activeFilter !== 'all'" class="button button-outline" type="button" @click="search = ''; activeFilter = 'all'">Limpiar búsqueda y filtros</button><RouterLink v-else class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink></section>
    <p class="account-data-caption">Los pedidos con prefijo DEMO son datos locales. Las compras del checkout de demostración también aparecerán asociadas a este correo.</p>
  </div>
</template>
