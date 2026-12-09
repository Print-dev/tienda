<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import AccountOrderCard from '../../components/account/AccountOrderCard.vue'
import { useAuthStore } from '../../stores/auth'
import { useDemoAccount } from '../../composables/useDemoAccount'
import { useDemoOrders } from '../../composables/useDemoOrders'
import { useShoppingBag } from '../../composables/useShoppingBag'
import { orderStatus } from '../../utils/accountOrders'

const authStore = useAuthStore()
const { addresses } = useDemoAccount()
const { ordersForCustomer } = useDemoOrders()
const { favorites } = useShoppingBag()
const orders = computed(() => ordersForCustomer(authStore.user?.email ?? ''))
const displayName = computed(() => authStore.user?.name?.split(/\s+/)[0] ?? '')
const initials = computed(() => String(authStore.user?.name ?? '')
  .trim()
  .split(/\s+/)
  .slice(0, 2)
  .map((part) => part[0] ?? '')
  .join('')
  .toLocaleUpperCase('es'))
const pendingCount = computed(() => orders.value.filter((order) => ['pending', 'preparing'].includes(orderStatus(order).tone)).length)
const shippedCount = computed(() => orders.value.filter((order) => orderStatus(order).tone === 'shipped').length)
const recentOrders = computed(() => orders.value.slice(0, 3))
const shortcuts = [
  { label: 'Ver mis pedidos', detail: 'Consulta el estado de tus compras', route: 'account-orders', icon: 'bag' },
  { label: 'Administrar direcciones', detail: 'Mantén tus entregas al día', route: 'account-addresses', icon: 'pin' },
  { label: 'Consultar favoritos', detail: 'Prendas que guardaste', route: 'account-favorites', icon: 'heart' },
  { label: 'Editar mi perfil', detail: 'Actualiza tus datos personales', route: 'account-profile', icon: 'user' },
]
</script>

<template>
  <div class="account-dashboard">
    <AccountPageHeading eyebrow="RESUMEN DE TU ESPACIO" title="Mi cuenta" description="Revisa tus compras y mantén a mano lo que necesitas." />
    <section class="account-welcome-card"><div><span class="eyebrow">HOLA, {{ displayName.toLocaleUpperCase('es') }}</span><h2>Qué bueno verte por aquí.</h2><p>Desde este espacio puedes seguir tus pedidos, actualizar tus datos y volver a tus prendas favoritas.</p></div><span class="account-welcome-initials" aria-hidden="true">{{ initials }}</span></section>

    <section class="account-stat-grid" aria-label="Resumen de actividad">
      <article class="account-stat-card"><span class="account-stat-icon">▤</span><span class="account-stat-label">Pedidos totales</span><strong>{{ orders.length }}</strong><small>Compras registradas</small></article>
      <article class="account-stat-card"><span class="account-stat-icon">◷</span><span class="account-stat-label">Por completar</span><strong>{{ pendingCount }}</strong><small>Pendientes o en preparación</small></article>
      <article class="account-stat-card"><span class="account-stat-icon">↗</span><span class="account-stat-label">Enviados</span><strong>{{ shippedCount }}</strong><small>En camino a su destino</small></article>
      <article class="account-stat-card"><span class="account-stat-icon">♡</span><span class="account-stat-label">Favoritos</span><strong>{{ favorites.length }}</strong><small>Prendas guardadas</small></article>
    </section>

    <section class="account-section-block">
      <div class="account-section-title"><div><span class="eyebrow">LO MÁS RECIENTE</span><h2>Mis pedidos</h2></div><RouterLink class="account-text-action" :to="{ name: 'account-orders' }">Ver todos <span aria-hidden="true">↗</span></RouterLink></div>
      <div v-if="recentOrders.length" class="account-order-list"><AccountOrderCard v-for="order in recentOrders" :key="order.order_number" :order="order" compact /></div>
      <div v-else class="account-inline-empty"><p>Aún no tienes compras registradas.</p><RouterLink :to="{ name: 'catalog' }">Explorar prendas</RouterLink></div>
    </section>

    <section class="account-section-block account-shortcuts-section">
      <div class="account-section-title"><div><span class="eyebrow">ACCESOS RÁPIDOS</span><h2>¿Qué necesitas hacer?</h2></div></div>
      <div class="account-shortcut-grid">
        <RouterLink v-for="shortcut in shortcuts" :key="shortcut.route" class="account-shortcut-card" :to="{ name: shortcut.route }">
          <span class="account-shortcut-icon"><svg v-if="shortcut.icon === 'bag'" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg><svg v-else-if="shortcut.icon === 'pin'" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg><svg v-else-if="shortcut.icon === 'heart'" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.3 5.8a5 5 0 0 0-7.1 0L12 7l-1.2-1.2a5 5 0 0 0-7.1 7.1L12 21l8.3-8.1a5 5 0 0 0 0-7.1Z"/></svg><svg v-else viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5.5 20c.7-3.4 3-5 6.5-5s5.8 1.6 6.5 5"/></svg></span>
          <span class="account-shortcut-copy"><strong>{{ shortcut.label }}</strong><small>{{ shortcut.detail }}</small></span><span class="account-shortcut-arrow" aria-hidden="true">↗</span>
        </RouterLink>
      </div>
    </section>
    <p class="account-data-caption">Los pedidos mostrados aquí son ejemplos locales. Las compras reales aparecerán al integrar la API.</p>
  </div>
</template>
