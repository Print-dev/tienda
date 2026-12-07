<script setup>
import { computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppHeader from '../common/AppHeader.vue'
import AccountFooter from './AccountFooter.vue'
import { useAppStore } from '../../stores/store.js'
import { useShoppingBag } from '../../composables/useShoppingBag'
import { useDemoAccount } from '../../composables/useDemoAccount'

const router = useRouter()
const appStore = useAppStore()
const { itemCount, favorites } = useShoppingBag()
const { isAuthenticated } = useDemoAccount()
const featureProduct = computed(() => appStore.productos.items[0] ?? appStore.heroSlides[0] ?? {})

function onFavoriteRequest() {
  if (isAuthenticated.value) router.push({ name: 'account-favorites' })
}
</script>

<template>
  <div class="account-storefront">
    <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="onFavoriteRequest" />
    <main class="account-access-page page-wrap">
      <section class="account-access-layout">
        <aside class="account-access-image" :style="{ backgroundImage: `linear-gradient(180deg, rgb(0 0 0 / 0%) 42%, rgb(0 0 0 / 57%) 100%), url(${featureProduct.image ?? ''})` }" aria-label="Colección de temporada">
          <RouterLink class="account-access-wordmark" :to="{ name: 'home' }"><span>{{ featureProduct.brand || appStore.storeIdentity.name }}</span><strong>Tu estilo,<br>todos los días.</strong><small>Prendas para llevar a tu manera.</small></RouterLink>
        </aside>
        <section class="account-access-panel"><slot /></section>
      </section>
    </main>
    <AccountFooter />
  </div>
</template>
