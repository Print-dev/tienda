<script setup>
import { RouterLink } from 'vue-router'
import { useAppStore } from '../../stores/store'

const { storeIdentity } = useAppStore()
</script>

<template>
  <footer class="site-footer account-footer">
    <div class="footer-main page-wrap">
      <div class="footer-brand">
        <RouterLink class="wordmark wordmark-footer" :to="{ name: 'home' }"><span class="wordmark-mark">{{ storeIdentity.mark }}</span><span>{{ storeIdentity.name }}</span></RouterLink>
        <p>{{ storeIdentity.note }}</p>
      </div>
      <div class="footer-column"><span class="footer-label">TIENDA</span><RouterLink :to="{ name: 'catalog' }">Explorar prendas</RouterLink><RouterLink :to="{ name: 'cart' }">Mi carrito</RouterLink><RouterLink :to="{ name: 'home', hash: '#recomendados' }">Recomendados</RouterLink></div>
      <div class="footer-column"><span class="footer-label">TU CUENTA</span><RouterLink :to="{ name: 'account-home' }">Mi cuenta</RouterLink><RouterLink :to="{ name: 'account-orders' }">Mis pedidos</RouterLink><RouterLink :to="{ name: 'account-favorites' }">Mis favoritos</RouterLink></div>
    </div>
    <div class="footer-bottom page-wrap"><span>© {{ new Date().getFullYear() }} {{ storeIdentity.name }}</span><span>Una tienda de ropa para todos los días.</span></div>
  </footer>
</template>
