<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import CheckoutConfirmation from '../components/checkout/CheckoutConfirmation.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAuthStore } from '../stores/auth'
import { getOrder } from '../services/orders'

const route = useRoute()
const authStore = useAuthStore()
const bag = useShoppingBag()
const order = ref(null)
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    const { data } = await getOrder(String(route.params.orderNumber))
    order.value = data.data
  } catch (requestError) {
    error.value = requestError.response?.status === 404
      ? 'No encontramos ese pedido en tu cuenta.'
      : 'No se pudo consultar la confirmación del pedido.'
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <AppHeader :cart-count="bag.itemCount" :favorite-count="bag.favorites.length" />
  <p v-if="loading" class="checkout-global-error" role="status">Cargando pedido…</p>
  <section v-else-if="error" class="checkout-empty page-wrap"><div class="checkout-empty-card"><h1>No se pudo mostrar el pedido</h1><p>{{ error }}</p></div></section>
  <CheckoutConfirmation v-else :order="order" />
</template>
