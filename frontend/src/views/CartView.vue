<script setup>
import { computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { formatPrice, storeIdentity, variantForSku } from '../stores/store.js'

const router = useRouter()
const { lines, favorites, itemCount, subtotal, updateQuantity, remove, productForLine } = useShoppingBag()
const brandMark = computed(() => storeIdentity.mark || `${storeIdentity.name.charAt(0).toLocaleLowerCase('es')}.`)
const discounts = computed(() => lines.value.reduce((sum, line) => {
  const regularPrice = Number(line.previousPrice)
  const salePrice = Number(line.price)
  return regularPrice > salePrice ? sum + (regularPrice - salePrice) * line.quantity : sum
}, 0))
const originalSubtotal = computed(() => subtotal.value + discounts.value)
const shipping = computed(() => lines.value.length ? 12 : 0)
const total = computed(() => subtotal.value + shipping.value)

function setQuantity(line, value) {
  updateQuantity(line.id, line.sku, value)
}

function sizeForLine(line) {
  return line.size || variantForSku(productForLine(line), line.sku)?.size || 'Única'
}

function colorForLine(line) {
  return line.color || variantForSku(productForLine(line), line.sku)?.color || productForLine(line).color
}
</script>

<template>
  <div class="storefront cart-storefront">
    <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="router.push({ name: 'home', hash: '#recomendados' })" />
    <main class="cart-page page-wrap">
      <nav class="breadcrumbs" aria-label="Migas de pan">
        <RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span><RouterLink :to="{ name: 'catalog' }">Catálogo</RouterLink><span aria-hidden="true">/</span><span aria-current="page">Mi carrito</span>
      </nav>

      <header class="cart-page-heading">
        <div><span class="eyebrow">TU SELECCIÓN</span><h1>Mi carrito</h1></div>
        <span class="cart-item-count">{{ itemCount }} {{ itemCount === 1 ? 'producto' : 'productos' }}</span>
      </header>

      <div v-if="lines.length" class="cart-layout">
        <section class="cart-products" aria-label="Productos en el carrito">
          <div class="cart-products-heading"><span>Producto</span><span>Precio</span><span>Subtotal</span></div>
          <TransitionGroup name="cart-item" tag="div" class="cart-items">
            <article v-for="line in lines" :key="line.id + '-' + line.sku" class="cart-item">
              <RouterLink class="cart-product-image" :to="{ name: 'product', params: { slug: line.slug }, query: { variante: line.sku } }" :aria-label="'Ver ' + line.name">
                <img :src="productForLine(line).image" :alt="productForLine(line).imageAlt" loading="lazy" />
              </RouterLink>
              <div class="cart-product-info">
                <span class="cart-product-brand">{{ line.brand }}</span>
                <RouterLink class="cart-product-name" :to="{ name: 'product', params: { slug: line.slug }, query: { variante: line.sku } }">{{ line.name }}</RouterLink>
                <span class="cart-variant">Talla {{ sizeForLine(line) }} <span aria-hidden="true">·</span> {{ colorForLine(line) }}</span>
                <span class="cart-sku">SKU: {{ line.sku }}</span>
                <div class="cart-item-controls">
                  <div class="cart-quantity" role="group" :aria-label="'Cantidad de ' + line.name">
                    <button type="button" :aria-label="'Disminuir cantidad de ' + line.name" :disabled="line.quantity <= 1" @click="setQuantity(line, line.quantity - 1)">−</button>
                    <Transition name="quantity-bump" mode="out-in"><output :key="line.quantity" :aria-label="'Cantidad: ' + line.quantity">{{ line.quantity }}</output></Transition>
                    <button type="button" :aria-label="'Aumentar cantidad de ' + line.name" @click="setQuantity(line, line.quantity + 1)">+</button>
                  </div>
                  <button class="cart-remove" type="button" :aria-label="'Quitar ' + line.name + ' del carrito'" @click="remove(line.id, line.sku)">Eliminar</button>
                </div>
              </div>
              <div class="cart-item-prices"><span class="cart-unit-price">{{ formatPrice(line.price) }} <small>c/u</small></span><strong>{{ formatPrice(line.price * line.quantity) }}</strong><del v-if="line.previousPrice > line.price">{{ formatPrice(line.previousPrice * line.quantity) }}</del></div>
            </article>
          </TransitionGroup>
          <RouterLink class="cart-continue-link" :to="{ name: 'catalog' }"><span aria-hidden="true">←</span> Continuar comprando</RouterLink>
        </section>

        <aside class="cart-summary" aria-labelledby="cart-summary-title">
          <span class="eyebrow">UN PASO MÁS</span><h2 id="cart-summary-title">Resumen de compra</h2>
          <div class="cart-summary-lines">
            <div><span>Subtotal</span><strong>{{ formatPrice(originalSubtotal) }}</strong></div>
            <div v-if="discounts > 0" class="cart-summary-discount"><span>Descuentos</span><strong>−{{ formatPrice(discounts) }}</strong></div>
            <div><span>Envío <small>(estimado)</small></span><strong>{{ formatPrice(shipping) }}</strong></div>
          </div>
          <div class="cart-summary-total"><span>Total</span><strong>{{ formatPrice(total) }}</strong></div>
          <p class="cart-shipping-note">Costo de envío simulado. Se confirma al continuar con la compra.</p>
          <RouterLink class="button button-dark cart-checkout-button" :to="{ name: 'checkout' }">Continuar con la compra <span aria-hidden="true">→</span></RouterLink>
          <RouterLink class="cart-summary-continue" :to="{ name: 'catalog' }">Continuar comprando</RouterLink>
        </aside>
      </div>

      <section v-else class="cart-empty-state" aria-labelledby="cart-empty-title">
        <span class="cart-empty-mark">{{ brandMark }}</span>
        <span class="eyebrow">TODAVÍA HAY MUCHO POR DESCUBRIR</span>
        <h2 id="cart-empty-title">Tu carrito está vacío.</h2>
        <p>Cuando encuentres algo que te guste, aquí podrás revisar tu selección antes de continuar.</p>
        <RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink>
      </section>
    </main>
    <footer class="detail-footer cart-footer"><div class="page-wrap"><RouterLink class="wordmark" :to="{ name: 'home' }"><span class="wordmark-mark">{{ storeIdentity.mark }}</span>{{ storeIdentity.name }}</RouterLink><span>Ropa para todos los días.</span><RouterLink :to="{ name: 'catalog' }">Seguir explorando</RouterLink></div></footer>
  </div>
</template>
