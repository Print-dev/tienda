<script setup>
import { computed, ref } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import AppHeader from '../common/AppHeader.vue'
import AccountFooter from './AccountFooter.vue'
import { useShoppingBag } from '../../composables/useShoppingBag'
import { useAuthStore } from '../../stores/auth'
import { useAddressesStore } from '../../stores/addresses'

const route = useRoute()
const router = useRouter()
const { itemCount, favorites, clearAuthenticatedCart, clearAuthenticatedFavorites, initialize, initializeFavorites } = useShoppingBag()
const addressesStore = useAddressesStore()
const authStore = useAuthStore()
const logoutError = ref('')
const initials = computed(() => String(authStore.user?.name ?? '')
  .trim()
  .split(/\s+/)
  .slice(0, 2)
  .map((part) => part[0] ?? '')
  .join('')
  .toLocaleUpperCase('es'))
const navItems = [
  { label: 'Resumen', route: 'account-home', icon: 'grid' },
  { label: 'Mi perfil', route: 'account-profile', icon: 'user' },
  { label: 'Mis direcciones', route: 'account-addresses', icon: 'pin' },
  { label: 'Mis favoritos', route: 'account-favorites', icon: 'heart' },
  { label: 'Mis pedidos', route: 'account-orders', icon: 'bag' },
]

function isActive(item) {
  if (item.route === 'account-addresses') return route.name === item.route || route.name === 'account-address-new' || route.name === 'account-address-edit'
  if (item.route === 'account-orders') return route.name === item.route || route.name === 'account-order-detail'
  return route.name === item.route
}

function onFavoriteRequest() {
  router.push({ name: 'account-favorites' })
}

async function signOut() {
  logoutError.value = ''
  try {
    await authStore.logout()
    clearAuthenticatedCart()
    clearAuthenticatedFavorites()
    addressesStore.clear()
    await initialize(false).catch(() => {})
    await initializeFavorites(false).catch(() => {})
    await router.replace({ name: 'home' })
  } catch {
    logoutError.value = 'No se pudo cerrar la sesión. Inténtalo de nuevo.'
  }
}
</script>

<template>
  <div class="account-storefront">
    <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="onFavoriteRequest" />
    <main class="account-page page-wrap">
      <div class="account-shell">
        <aside class="account-sidebar" aria-label="Navegación de Mi cuenta">
          <div class="account-user-card">
            <span class="account-avatar" aria-hidden="true">{{ initials }}</span>
            <span class="account-user-copy"><strong>{{ authStore.user?.name }}</strong><small>{{ authStore.user?.email }}</small></span>
          </div>
          <nav class="account-nav">
            <RouterLink v-for="item in navItems" :key="item.route" :to="{ name: item.route }" :class="{ 'is-active': isActive(item) }" :aria-current="isActive(item) ? 'page' : undefined">
              <svg v-if="item.icon === 'grid'" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
              <svg v-else-if="item.icon === 'user'" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5.5 20c.7-3.4 3-5 6.5-5s5.8 1.6 6.5 5"/></svg>
              <svg v-else-if="item.icon === 'pin'" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg>
              <svg v-else-if="item.icon === 'heart'" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.3 5.8a5 5 0 0 0-7.1 0L12 7l-1.2-1.2a5 5 0 0 0-7.1 7.1L12 21l8.3-8.1a5 5 0 0 0 0-7.1Z"/></svg>
              <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
              <span>{{ item.label }}</span>
            </RouterLink>
          </nav>
          <button class="account-signout" type="button" @click="signOut"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 15 12 10 7M15 12H4"/><path d="M13 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/></svg>Cerrar sesión</button>
          <p v-if="logoutError" class="field-error" role="alert">{{ logoutError }}</p>
        </aside>
        <section class="account-content" aria-live="polite"><RouterView /></section>
      </div>
    </main>
    <AccountFooter />
  </div>
</template>
