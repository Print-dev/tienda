<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import AccountOrderCard from '../../components/account/AccountOrderCard.vue'
import { getOrders } from '../../services/orders'
import { orderFilters, orderMatchesFilter } from '../../utils/accountOrders'

const orders = ref([])
const activeFilter = ref('all')
const search = ref('')
const sortOrder = ref('newest')
const loading = ref(false)
const loadingMore = ref(false)
const error = ref('')
const page = ref(1)
const lastPage = ref(1)
const shownOrders = computed(() => {
  const query = search.value.trim().toLocaleLowerCase('es')
  return orders.value.filter((order) => orderMatchesFilter(order, activeFilter.value))
    .filter((order) => !query || order.numero_orden.toLocaleLowerCase('es').includes(query))
    .sort((a, b) => sortOrder.value === 'newest' ? new Date(b.created_at) - new Date(a.created_at) : new Date(a.created_at) - new Date(b.created_at))
})

async function loadOrders(nextPage = 1) {
  const isMore = nextPage > 1
  if (isMore) loadingMore.value = true
  else loading.value = true
  error.value = ''
  try {
    const { data } = await getOrders({ page: nextPage })
    orders.value = isMore ? [...orders.value, ...data.data] : data.data
    page.value = data.meta.current_page
    lastPage.value = data.meta.last_page
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'No se pudo cargar tu historial de pedidos.'
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

onMounted(() => loadOrders())
</script>

<template>
  <div class="account-orders-page">
    <AccountPageHeading title="Mis pedidos" description="Revisa tus compras y el estado de cada pedido." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis pedidos' }]" />
    <div v-if="loading" class="account-empty-state" role="status">Cargando tus pedidos…</div>
    <template v-else>
      <div class="account-order-tools"><label class="account-order-search" for="order-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/></svg><input id="order-search" v-model="search" type="search" placeholder="Buscar por número de pedido"></label><label class="account-order-sort" for="order-sort"><span>Ordenar</span><select id="order-sort" v-model="sortOrder"><option value="newest">Más recientes</option><option value="oldest">Más antiguos</option></select></label></div>
      <div class="account-order-filters" role="tablist" aria-label="Filtrar pedidos"><button v-for="filter in orderFilters" :key="filter.id" type="button" role="tab" :aria-selected="activeFilter === filter.id" :class="{ 'is-active': activeFilter === filter.id }" @click="activeFilter = filter.id">{{ filter.label }}<span>{{ orders.filter((order) => orderMatchesFilter(order, filter.id)).length }}</span></button></div>
      <p v-if="error" class="account-form-alert" role="alert">{{ error }} <button type="button" class="account-text-action" @click="loadOrders(page)">Reintentar</button></p>
      <div v-else-if="shownOrders.length" class="account-order-list account-orders-list"><AccountOrderCard v-for="order in shownOrders" :key="order.numero_orden" :order="order" /></div>
      <section v-else class="account-empty-state account-order-empty"><span class="account-empty-symbol" aria-hidden="true">⌕</span><h2>{{ orders.length ? 'No encontramos pedidos' : 'Aún no tienes pedidos' }}</h2><p>{{ orders.length ? 'Prueba otro filtro o número de pedido.' : 'Cuando confirmes una compra, aparecerá en este espacio.' }}</p><button v-if="search || activeFilter !== 'all'" class="button button-outline" type="button" @click="search = ''; activeFilter = 'all'">Limpiar búsqueda y filtros</button><RouterLink v-else class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink></section>
      <button v-if="page < lastPage && !error" class="button button-outline" type="button" :disabled="loadingMore" @click="loadOrders(page + 1)">{{ loadingMore ? 'Cargando…' : 'Cargar más pedidos' }}</button>
    </template>
  </div>
</template>
