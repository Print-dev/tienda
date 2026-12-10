<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import OrderSummary from '../components/checkout/OrderSummary.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/store.js'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { storeIdentity } = useAppStore()
const bag = useShoppingBag()
const { lines, itemCount, summary, favorites, loading, syncing, error } = bag
const message = ref('')

async function confirmPurchase() {
  message.value = ''
  if (!authStore.isAuthenticated) {
    await router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }

  try {
    await bag.initialize(true)
  } catch {
    message.value = bag.error.value || 'No se pudo sincronizar tu bolsa. Inténtalo de nuevo.'
    return
  }

  message.value = 'Tu bolsa está lista. La creación del pedido y el pago se habilitarán en una etapa posterior.'
}

function onFavoriteRequest() {
  router.push({ name: 'home', hash: '#prendas-sugeridas' })
}
</script>

<template>
  <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="onFavoriteRequest" />
  <main class="checkout-page page-wrap">
    <nav class="checkout-breadcrumbs" aria-label="Migas de pan">
      <RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span>/</span><RouterLink :to="{ name: 'cart' }">Carrito</RouterLink><span>/</span><span aria-current="page">Finalizar compra</span>
    </nav>

    <section v-if="!lines.length && !loading && !error" class="checkout-empty" aria-labelledby="checkout-title">
      <span class="eyebrow">{{ storeIdentity.name }} · TU COMPRA</span>
      <h1 id="checkout-title">Finalizar compra</h1>
      <div class="checkout-empty-card"><span class="checkout-empty-icon" aria-hidden="true">○</span><h2>Tu bolsa está vacía</h2><p>Agrega productos antes de consultar el resumen de compra.</p><div><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink><RouterLink class="text-link" :to="{ name: 'cart' }">Volver a la bolsa</RouterLink></div></div>
    </section>

    <template v-else>
      <header class="checkout-page-heading">
        <div><span class="eyebrow">{{ storeIdentity.name }} · TU COMPRA</span><h1>Finalizar compra</h1><p>Revisa los productos antes de continuar.</p></div>
        <span class="checkout-lock">{{ authStore.isAuthenticated ? 'Sesión iniciada' : 'Puedes continuar como invitado' }}</span>
      </header>
      <p v-if="loading" class="checkout-global-error" role="status">Actualizando tu bolsa…</p>
      <p v-if="syncing" class="checkout-global-error" role="status">Sincronizando los productos con tu cuenta…</p>
      <p v-if="error || message" class="checkout-global-error" role="alert">{{ message || error }}</p>

      <div class="checkout-layout">
        <section class="checkout-form-column checkout-form-section">
          <span class="eyebrow">SIGUIENTE PASO</span>
          <h2>{{ authStore.isAuthenticated ? 'Tu cuenta está lista' : 'Inicia sesión al confirmar' }}</h2>
          <p v-if="authStore.isAuthenticated">Los productos y cantidades están guardados en el carrito de tu cuenta.</p>
          <p v-else>Podrás revisar tu bolsa como invitado. Al continuar, inicia sesión o crea tu cuenta y volverás aquí con tus productos.</p>
          <p>Los datos de envío, la creación del pedido y el pago se conectarán en una etapa posterior.</p>
        </section>
        <div class="checkout-summary-column">
          <OrderSummary
            :lines="lines"
            :item-count="summary.cantidad_items"
            :original-subtotal="summary.subtotal_anterior"
            :discount="summary.descuento"
            :total="summary.total"
            :loading="loading || syncing"
            :is-authenticated="authStore.isAuthenticated"
            @confirm="confirmPurchase"
          />
          <RouterLink class="checkout-back-link" :to="{ name: 'cart' }">← Volver a la bolsa</RouterLink>
        </div>
      </div>
    </template>
  </main>
</template>
