<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAppStore } from '../stores/store.js'

const router = useRouter()
const { formatPrice, storeIdentity } = useAppStore()
const bag = useShoppingBag()
const { lines, favorites, itemCount, subtotal, summary, loading, syncing, syncRetryPending, error, notice, updateQuantity, remove, productForLine } = bag
const operationError = ref('')
const brandMark = computed(() => storeIdentity.mark || `${storeIdentity.name.charAt(0).toLocaleLowerCase('es')}.`)
const discounts = computed(() => Number(summary.value.descuento) || 0)
const originalSubtotal = computed(() => Number(summary.value.subtotal_anterior) || 0)

async function setQuantity(line, value) {
  operationError.value = ''
  try {
    await updateQuantity(line, value)
  } catch (requestError) {
    operationError.value = requestError.response?.data?.errors?.cantidad?.[0] ?? 'No se pudo actualizar la cantidad.'
  }
}

async function removeLine(line) {
  operationError.value = ''
  try {
    await remove(line)
  } catch {
    operationError.value = 'No se pudo eliminar el producto. Inténtalo de nuevo.'
  }
}

async function clearCart() {
  if (!window.confirm('¿Quieres vaciar tu bolsa?')) return

  operationError.value = ''
  try {
    await bag.clear()
  } catch {
    operationError.value = 'No se pudo vaciar la bolsa. Inténtalo de nuevo.'
  }
}

function sizeForLine(line) {
  return line.size || productForLine(line).size || 'Única'
}

function colorForLine(line) {
  return line.color || productForLine(line).color || ''
}

function variantLabel(line) {
  if (line.label) return line.label
  return [`Talla ${sizeForLine(line)}`, colorForLine(line)].filter(Boolean).join(' · ')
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
        <div class="cart-heading-actions">
          <span class="cart-item-count">{{ itemCount }} {{ itemCount === 1 ? 'producto' : 'productos' }}</span>
          <button class="cart-clear-button" type="button" :disabled="!lines.length || loading || syncing || syncRetryPending" @click="clearCart">Vaciar bolsa</button>
        </div>
      </header>

      <p v-if="loading" class="checkout-global-error" role="status">Actualizando tu bolsa…</p>
      <p v-if="error || operationError" class="checkout-global-error" role="alert">{{ operationError || error }}</p>
      <p v-if="notice" class="checkout-global-error" role="status">{{ notice }}</p>
      <p v-if="syncing" class="checkout-global-error" role="status">Sincronizando tu bolsa con tu cuenta…</p>

      <div v-if="lines.length" class="cart-layout">
        <section class="cart-products" aria-label="Productos en el carrito">
          <div class="cart-products-heading"><span>Producto</span><span>Precio</span><span>Subtotal</span></div>
          <TransitionGroup name="cart-item" tag="div" class="cart-items">
            <article v-for="line in lines" :key="line.variantId" class="cart-item">
              <RouterLink v-if="line.slug" class="cart-product-image" :to="{ name: 'product', params: { slug: line.slug }, query: { variante: line.sku } }" :aria-label="'Ver ' + line.name">
                <img :src="productForLine(line).image" :alt="productForLine(line).imageAlt" loading="lazy" />
              </RouterLink>
              <div v-else class="cart-product-image"><img :src="productForLine(line).image" :alt="productForLine(line).imageAlt" /></div>
              <div class="cart-product-info">
                <span class="cart-product-brand">{{ line.brand }}</span>
                <RouterLink v-if="line.slug" class="cart-product-name" :to="{ name: 'product', params: { slug: line.slug }, query: { variante: line.sku } }">{{ line.name }}</RouterLink>
                <span v-else class="cart-product-name">{{ line.name }}</span>
                <span class="cart-variant">{{ variantLabel(line) }}</span>
                <span v-if="line.sku" class="cart-sku">SKU: {{ line.sku }}</span>
                <span v-if="!line.available" class="field-error" role="status">Producto no disponible con esta cantidad. Puedes quitarlo de la bolsa.</span>
                <div class="cart-item-controls">
                  <div class="cart-quantity" role="group" :aria-label="'Cantidad de ' + line.name">
                    <button type="button" :aria-label="'Disminuir cantidad de ' + line.name" :disabled="!line.canUpdate || line.quantity <= 1 || loading || syncing || syncRetryPending" @click="setQuantity(line, line.quantity - 1)">−</button>
                    <Transition name="quantity-bump" mode="out-in"><output :key="line.quantity" :aria-label="'Cantidad: ' + line.quantity">{{ line.quantity }}</output></Transition>
                    <button type="button" :aria-label="'Aumentar cantidad de ' + line.name" :disabled="!line.available || line.quantity >= line.maxQuantity || loading || syncing || syncRetryPending" @click="setQuantity(line, line.quantity + 1)">+</button>
                  </div>
                  <button class="cart-remove" type="button" :disabled="loading || syncing || syncRetryPending" :aria-label="'Quitar ' + line.name + ' del carrito'" @click="removeLine(line)">Eliminar</button>
                </div>
                <p v-if="line.stock > 0 && line.stock < 8" class="low-stock-badge" role="status">
                  {{ line.stock === 1 ? 'Última unidad disponible' : `Últimas ${line.stock} unidades disponibles` }}
                </p>
              </div>
              <div class="cart-item-prices"><span class="cart-unit-price">{{ formatPrice(line.price) }} <small>c/u</small></span><strong>{{ formatPrice(line.lineSubtotal) }}</strong><del v-if="line.previousPrice > line.price">{{ formatPrice(line.previousLineTotal) }}</del></div>
            </article>
          </TransitionGroup>
          <RouterLink class="cart-continue-link" :to="{ name: 'catalog' }"><span aria-hidden="true">←</span> Continuar comprando</RouterLink>
        </section>

        <aside class="cart-summary" aria-labelledby="cart-summary-title">
          <span class="eyebrow">UN PASO MÁS</span><h2 id="cart-summary-title">Resumen de compra</h2>
          <div class="cart-summary-lines">
            <div><span>Subtotal</span><strong>{{ formatPrice(originalSubtotal) }}</strong></div>
            <div v-if="discounts > 0" class="cart-summary-discount"><span>Descuentos</span><strong>−{{ formatPrice(discounts) }}</strong></div>
            <div><span>Envío</span><strong>Por calcular</strong></div>
          </div>
          <div class="cart-summary-total"><span>Total de productos</span><strong>{{ formatPrice(summary.total) }}</strong></div>
          <p class="cart-shipping-note">El envío se calculará en una etapa posterior.</p>
          <RouterLink class="button button-dark cart-checkout-button" :to="{ name: 'checkout' }">Continuar con la compra <span aria-hidden="true">→</span></RouterLink>
          <RouterLink class="cart-summary-continue" :to="{ name: 'catalog' }">Continuar comprando</RouterLink>
        </aside>
      </div>

      <section v-else-if="!loading && !error" class="cart-empty-state" aria-labelledby="cart-empty-title">
        <span class="cart-empty-mark">{{ brandMark }}</span>
        <span class="eyebrow">TODAVÍA HAY MUCHO POR DESCUBRIR</span>
        <h2 id="cart-empty-title">Tu carrito está vacío.</h2>
        <p>Cuando encuentres algo que te guste, aquí podrás revisar tu selección antes de continuar.</p>
        <RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink>
      </section>
      <section v-else-if="loading" class="cart-empty-state" role="status">Cargando tu bolsa…</section>
    </main>
    <footer class="detail-footer cart-footer"><div class="page-wrap"><RouterLink class="wordmark" :to="{ name: 'home' }"><span class="wordmark-mark">{{ storeIdentity.mark }}</span>{{ storeIdentity.name }}</RouterLink><span>Ropa para todos los días.</span><RouterLink :to="{ name: 'catalog' }">Seguir explorando</RouterLink></div></footer>
  </div>
</template>
