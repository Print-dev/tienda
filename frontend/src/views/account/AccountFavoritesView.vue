<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import ProductCard from '../../components/products/ProductCard.vue'
import { useShoppingBag } from '../../composables/useShoppingBag'

const bag = useShoppingBag()
const { favorites, favoriteProducts, favoriteLoading, favoritePending, favoriteError, toggleFavorite, initializeFavorites } = bag
const visibleProducts = computed(() => favoriteProducts.value)

async function changeFavorite(id) {
  try {
    await toggleFavorite(id)
  } catch {
    // El error compartido se presenta debajo del encabezado.
  }
}
</script>

<template>
  <div class="account-favorites-page">
    <AccountPageHeading title="Mis favoritos" description="Prendas que guardaste para volver a ellas cuando quieras." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis favoritos' }]" />
    <div class="account-section-title account-favorites-heading"><div><span class="eyebrow">TUS PRENDAS GUARDADAS</span><h2>{{ favorites.length }} {{ favorites.length === 1 ? 'favorito' : 'favoritos' }}</h2></div><RouterLink v-if="favorites.length" class="account-text-action" :to="{ name: 'catalog' }">Explorar más <span aria-hidden="true">↗</span></RouterLink></div>
    <p v-if="favoriteError" class="account-form-alert" role="alert">{{ favoriteError }} <button class="text-button" type="button" @click="initializeFavorites(true, true).catch(() => {})">Intentar de nuevo</button></p>
    <p v-if="favoriteLoading && !visibleProducts.length" class="account-data-caption" role="status">Cargando tus favoritos...</p>
    <div v-if="visibleProducts.length" class="product-grid account-favorite-grid"><ProductCard v-for="product in visibleProducts" :key="product.id" :product="product" :favorite="favorites.includes(product.id)" :favorite-pending="favoritePending.includes(Number(product.id))" @favorite="changeFavorite" /></div>
    <section v-else-if="!favoriteLoading && !favoriteError" class="account-empty-state"><span class="account-empty-symbol" aria-hidden="true">♡</span><h2>{{ favorites.length ? 'Tus favoritos no están visibles en el catálogo' : 'Tu lista empieza aquí' }}</h2><p>{{ favorites.length ? 'Conservamos tus favoritos aunque alguno ya no esté disponible.' : 'Guarda con el corazón las prendas que quieras tener a mano.' }}</p><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink></section>
  </div>
</template>
