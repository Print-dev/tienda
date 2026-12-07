<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AccountPageHeading from '../../components/account/AccountPageHeading.vue'
import ProductCard from '../../components/products/ProductCard.vue'
import { useShoppingBag } from '../../composables/useShoppingBag'
import { useAppStore } from '../../stores/store.js'

const appStore = useAppStore()
const { favorites, toggleFavorite } = useShoppingBag()
const favoriteProducts = computed(() => appStore.productos.items.filter((product) => favorites.value.includes(product.id)))
</script>

<template>
  <div class="account-favorites-page">
    <AccountPageHeading title="Mis favoritos" description="Prendas que guardaste para volver a ellas cuando quieras." :breadcrumbs="[{ label: 'Mi cuenta', to: { name: 'account-home' } }, { label: 'Mis favoritos' }]" />
    <div class="account-section-title account-favorites-heading"><div><span class="eyebrow">TUS PRENDAS GUARDADAS</span><h2>{{ favoriteProducts.length }} {{ favoriteProducts.length === 1 ? 'favorito' : 'favoritos' }}</h2></div><RouterLink v-if="favoriteProducts.length" class="account-text-action" :to="{ name: 'catalog' }">Explorar más <span aria-hidden="true">↗</span></RouterLink></div>
    <div v-if="favoriteProducts.length" class="product-grid account-favorite-grid"><ProductCard v-for="product in favoriteProducts" :key="product.id" :product="product" :favorite="favorites.includes(product.id)" @favorite="toggleFavorite" /></div>
    <section v-else class="account-empty-state"><span class="account-empty-symbol" aria-hidden="true">♡</span><h2>Tu lista empieza aquí</h2><p>Guarda con el corazón las prendas que quieras tener a mano.</p><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink></section>
  </div>
</template>
