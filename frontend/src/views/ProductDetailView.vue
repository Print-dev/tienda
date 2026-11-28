<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAppStore } from '../stores/store.js'
import { useProductosStore } from '../stores/modules/productos.js'
const route = useRoute()
const router = useRouter()
const appStore = useAppStore()
const productosStore = useProductosStore()
const formatPrice = appStore.formatPrice
const storeIdentity = appStore.storeIdentity
const { lines, favorites, itemCount, subtotal, add, remove, productForLine } = useShoppingBag()
const quantity = ref(1)
const activeImage = ref(0)
const cartOpen = ref(false)
const toast = ref('')
let toastTimer
const apiProduct = computed(() => productosStore.detalle)
const options = computed(() => apiProduct.value?.opciones ?? [])
const selectedOptions = ref({})
const isColorOption = (option) => option?.tipo?.toLocaleLowerCase('es') === 'color'
  || option?.nombre?.toLocaleLowerCase('es').includes('color')
const colorOption = computed(() => options.value.find(isColorOption))
const selectedColor = computed(() => selectedOptions.value[colorOption.value?.nombre] ?? '')
const sizeOption = computed(() => options.value.find((option) => /talla|tama|size/i.test(option.nombre ?? '')))
const selectedSize = computed(() => selectedOptions.value[sizeOption.value?.nombre] ?? '')
const selectedOptionValueIds = computed(() => options.value
  .map((option) => option.valores?.find((value) => value.valor === selectedOptions.value[option.nombre])?.id)
  .filter((id) => id !== undefined))
const currentVariant = computed(() => {
  const variants = apiProduct.value?.variantes ?? []
  const variant = variants.find((item) => selectedOptionValueIds.value.length === options.value.length
    && selectedOptionValueIds.value.every((id) => item.opcion_valor_id?.includes(id)))
    ?? (variants.length === 1 ? variants[0] : null)
  return variant ? { ...variant, sku: variant.sku, size: selectedSize.value, color: selectedColor.value } : null
})
const product = computed(() => {
  const source = apiProduct.value
  if (!source) return null
  const variant = currentVariant.value
  const images = (source.productoImagenes ?? []).map((image) => image.url).filter(Boolean)
  const variantImage = source.productoImagenes?.find((image) => image.producto_variante_id === variant?.id)?.url
  const image = variantImage ?? images[0] ?? ''
  return {
    ...source,
    name: source.nombre ?? source.name ?? '',
    brand: source.marca?.nombre ?? source.marca ?? '',
    color: selectedColor.value,
    category: source.categoria ? { ...source.categoria, name: source.categoria.nombre ?? source.categoria.name } : null,
    price: Number(variant?.precio_vigente ?? source.precio_vigente ?? 0),
    previousPrice: Number(variant?.precio_anterior ?? source.precio_anterior ?? 0) || null,
    description: source.descripcion ?? source.description ?? '',
    image,
    imageAlt: source.alt ?? source.nombre ?? '',
    badge: null,
    sizes: [],
  }
})
const category = computed(() => product.value?.category ?? null)
const gallery = computed(() => {
  const productImages = apiProduct.value?.productoImagenes ?? []
  const variantImage = productImages.find((image) => image.producto_variante_id === currentVariant.value?.id)?.url
  const images = [variantImage, ...productImages.map((image) => image.url)].filter(Boolean)
  return images.length ? [...new Set(images)] : [product.value?.image].filter(Boolean)
})
const selectedSku = computed(() => currentVariant.value?.sku ?? '')
const discount = computed(() => {
  if (!product.value?.previousPrice || product.value.previousPrice <= product.value.price) return 0
  return Math.round((1 - product.value.price / product.value.previousPrice) * 100)
})
const stock = computed(() => Number(currentVariant.value?.stock ?? 0))
const swatchPalette = {
  negro: '#000000',
  blanco: '#ffffff',
  marfil: '#e9e4d9',
  rojo: '#d32f2f',
  oliva: '#72745b',
  azul: '#1565c0',
  marino: '#27394e',
  arena: '#bba98f',
  beige: '#d6c3a5',
  celeste: '#87ceeb',
  rosa: '#e8a0bf',
  verde: '#388e3c',
}

function colorForSwatch(value) {
  const apiColor = value?.color_hex ?? value?.hex ?? value?.color
  if (typeof apiColor === 'string' && /^#(?:[\da-f]{3}|[\da-f]{6})$/i.test(apiColor)) return apiColor

  const label = value?.valor ?? value
  if (typeof label === 'string' && /^#(?:[\da-f]{3}|[\da-f]{6})$/i.test(label)) return label
  const key = String(label ?? '').toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
  return Object.entries(swatchPalette).find(([name]) => key.includes(name))?.[1] ?? '#bba98f'
}


watch(() => route.params.slug, (slug) => {
  if (slug) productosStore.fetchProductoPorSlug(String(slug))
}, { immediate: true })

watch(
  () => [apiProduct.value, route.query.variante],
  ([loadedProduct, requestedSku]) => {
    if (!loadedProduct) return
    const variant = loadedProduct.variantes?.find((item) => item.sku === String(requestedSku ?? ''))
      ?? loadedProduct.variantes?.[0]
    selectedOptions.value = Object.fromEntries((loadedProduct.opciones ?? []).map((option) => {
      const selectedId = variant?.opcion_valor_id?.find((id) => option.valores?.some((value) => value.id === id))
      const selectedValue = option.valores?.find((value) => value.id === selectedId)?.valor
        ?? option.valores?.[0]?.valor
        ?? ''
      return [option.nombre, selectedValue]
    }))
    activeImage.value = 0
    quantity.value = 1
  },
  { immediate: true },
)

watch(
  selectedSku,
  (sku) => {
    if (!product.value || !sku || route.query.variante === sku) return
    router.replace({ query: { ...route.query, variante: sku } })
  },
  { flush: 'post' },
)

function optionValueIsAvailable(option, value) {
  const variants = apiProduct.value?.variantes ?? []
  const hasStock = (variant) => Number(variant.stock ?? 0) > 0

  // Al cambiar de color se conserva la libertad de elegir cualquier color con stock;
  // la talla se ajusta a una variante disponible de ese color.
  if (isColorOption(option)) {
    return variants.some((variant) => variant.opcion_valor_id?.includes(value.id) && hasStock(variant))
  }

  const otherSelectedIds = options.value
    .filter((otherOption) => otherOption.nombre !== option.nombre)
    .map((otherOption) => otherOption.valores?.find((item) => item.valor === selectedOptions.value[otherOption.nombre])?.id)
    .filter((id) => id !== undefined)

  return variants.some((variant) => hasStock(variant)
    && variant.opcion_valor_id?.includes(value.id)
    && otherSelectedIds.every((id) => variant.opcion_valor_id?.includes(id)))
}

function selectOption(option, value) {
  if (!optionValueIsAvailable(option, value)) return

  const variants = apiProduct.value?.variantes ?? []
  const selectedIds = options.value
    .filter((otherOption) => otherOption.nombre !== option.nombre)
    .map((otherOption) => otherOption.valores?.find((item) => item.valor === selectedOptions.value[otherOption.nombre])?.id)
    .filter((id) => id !== undefined)
  const candidates = variants.filter((variant) => variant.opcion_valor_id?.includes(value.id))
  const variant = candidates.find((candidate) => selectedIds.every((id) => candidate.opcion_valor_id?.includes(id)) && Number(candidate.stock ?? 0) > 0)
    ?? candidates.find((candidate) => Number(candidate.stock ?? 0) > 0)
  if (!variant) return

  selectedOptions.value = Object.fromEntries(options.value.map((otherOption) => {
    const valueId = variant.opcion_valor_id?.find((id) => otherOption.valores?.some((item) => item.id === id))
    return [otherOption.nombre, otherOption.valores?.find((item) => item.id === valueId)?.valor ?? '']
  }))
  activeImage.value = 0
}

function notify(message) {
  toast.value = message
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => (toast.value = ''), 2600)
}

function addToBag() {
  if (!product.value || !currentVariant.value) return
  const orderedQuantity = Math.min(stock.value, Math.max(1, Number(quantity.value) || 1))
  quantity.value = orderedQuantity
  add({ ...product.value, color: selectedColor.value, size: selectedSize.value }, orderedQuantity, currentVariant.value.sku)
  notify(`${product.value.name} se agregó a tu bolsa`)
}

onBeforeUnmount(() => {
  window.clearTimeout(toastTimer)
  productosStore.cancelDetalle()
})
</script>

<template>
  <div class="storefront detail-storefront">
    <AppHeader
      :cart-count="itemCount"
      :favorite-count="favorites.length"
      @toggle-cart="cartOpen = !cartOpen"
      @show-favorites="router.push({ name: 'home', hash: '#recomendados' })"
      @notify="notify"
    />

    <main v-if="product" class="product-detail page-wrap">
      <nav class="breadcrumbs" aria-label="Migas de pan">
        <RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span>
        <RouterLink v-if="category?.slug" :to="{ name: 'category', params: { slug: category.slug } }">{{ category.name }}</RouterLink><span v-if="category?.slug" aria-hidden="true">/</span>
        <span aria-current="page">{{ product.name }}</span>
      </nav>

      <section class="detail-layout" aria-labelledby="product-title">
        <div class="detail-gallery">
          <div class="detail-main-image">
            <img :src="gallery[activeImage]" :alt="`${product.imageAlt}${selectedColor ? ` en color ${selectedColor}` : ''} — vista ${activeImage + 1}`" />
            <span v-if="product.badge" class="product-badge">{{ product.badge }}</span>
          </div>
          <div class="detail-thumbnails" role="group" aria-label="Galería del producto">
            <button
              v-for="(image, index) in gallery"
              :key="image"
              class="detail-thumbnail"
              :class="{ 'is-active': activeImage === index }"
              type="button"
              :aria-label="`Mostrar imagen ${index + 1} de ${gallery.length}`"
              :aria-pressed="activeImage === index"
              @click="activeImage = index"
            ><img :src="image" :alt="''" loading="lazy" /></button>
          </div>
        </div>

        <div class="detail-info">
          <span class="eyebrow">{{ product.brand }}</span>
          <h1 id="product-title">{{ product.name }}</h1>
          <div class="detail-price-row">
            <p class="detail-price">{{ formatPrice(product.price) }}</p>
            <del v-if="product.previousPrice" class="detail-old-price">{{ formatPrice(product.previousPrice) }}</del>
            <span v-if="discount" class="detail-discount">-{{ discount }}%</span>
          </div>
          <p class="detail-description">{{ product.description || `${product.name}. Una prenda cómoda y versátil de ${product.brand}, pensada para acompañarte todos los días.` }}</p>

          <fieldset
            v-for="option in options"
            :key="option.nombre"
            class="detail-option"
            :class="{ 'detail-size-option': option === sizeOption }"
          >
            <legend>{{ option.nombre }} <span>{{ selectedOptions[option.nombre] }}</span></legend>
            <div v-if="isColorOption(option)" class="detail-swatches">
              <button
                v-for="value in option.valores"
                :key="value.id"
                class="detail-swatch"
                :class="{ 'is-selected': selectedOptions[option.nombre] === value.valor }"
                :style="{ '--swatch-color': colorForSwatch(value) }"
                type="button"
                :aria-label="value.valor"
                :aria-pressed="selectedOptions[option.nombre] === value.valor"
                :disabled="!optionValueIsAvailable(option, value)"
                @click="selectOption(option, value)"
              ></button>
            </div>
            <div v-else class="detail-sizes">
              <button
                v-for="value in option.valores"
                :key="value.id"
                class="detail-size"
                :class="{ 'is-selected': selectedOptions[option.nombre] === value.valor }"
                type="button"
                :aria-pressed="selectedOptions[option.nombre] === value.valor"
                :disabled="!optionValueIsAvailable(option, value)"
                @click="selectOption(option, value)"
              >{{ value.valor }}</button>
            </div>
          </fieldset>

          <div class="detail-buy-row">
            <label class="quantity-control"><span class="sr-only">Cantidad</span>
              <button type="button" aria-label="Restar una unidad" :disabled="quantity <= 1" @click="quantity = Math.max(1, quantity - 1)">−</button>
              <input v-model.number="quantity" type="number" min="1" :max="stock" aria-label="Cantidad" @change="quantity = Math.min(stock, Math.max(1, Number(quantity) || 1))" />
              <button type="button" aria-label="Sumar una unidad" :disabled="quantity >= stock" @click="quantity = Math.min(stock, quantity + 1)">+</button>
            </label>
            <button class="button button-dark detail-add-button" type="button" :disabled="!currentVariant || stock < 1" @click="addToBag">Agregar a la bolsa</button>
          </div>
          <p class="detail-stock"><span class="stock-dot"></span>{{ stock }} disponibles en esta variante</p>
          <div class="detail-shipping">
            <div><span class="shipping-icon" aria-hidden="true">↗</span><p><strong>Envío de demostración</strong><br />Entrega estimada en 2–5 días hábiles.</p></div>
            <div><span class="shipping-icon" aria-hidden="true">↺</span><p><strong>Cambios simples</strong><br />Solicítalos dentro de los primeros 30 días.</p></div>
          </div>
          <details class="detail-description-more"><summary>Descripción y cuidado</summary><p>{{ product.description || `Una pieza de ${product.brand}, pensada para combinar con lo que ya tienes.` }} Lavar con colores similares y seguir las indicaciones de la etiqueta.</p></details>
        </div>
      </section>
    </main>

    <main v-else-if="productosStore.detalleLoading" class="detail-not-found page-wrap" aria-live="polite">
      <span class="eyebrow">NOMA · TIENDA</span>
      <h1>Cargando producto…</h1>
    </main>

    <main v-else-if="productosStore.detalleError" class="detail-not-found page-wrap" role="alert">
      <span class="eyebrow">NOMA · TIENDA</span>
      <h1>No pudimos cargar este producto.</h1>
      <p>{{ productosStore.detalleError }}</p>
      <button class="button button-dark" type="button" @click="productosStore.fetchProductoPorSlug(String(route.params.slug))">Volver a intentar</button>
    </main>

    <main v-else class="detail-not-found page-wrap">
      <span class="eyebrow">NOMA · TIENDA DE DEMOSTRACIÓN</span>
      <h1>No encontramos este producto.</h1>
      <p>Puede que ya no esté disponible en esta selección.</p>
      <RouterLink class="button button-dark" :to="{ name: 'home' }">Volver a la tienda</RouterLink>
    </main>

    <footer class="detail-footer"><div class="page-wrap"><RouterLink class="wordmark" :to="{ name: 'home' }"><span class="wordmark-mark">{{ storeIdentity.mark }}</span>{{ storeIdentity.name }}</RouterLink><span>Ropa para todos los días.</span><RouterLink :to="{ name: 'home' }">Seguir explorando</RouterLink></div></footer>

    <Transition name="cart-pop">
      <aside v-if="cartOpen" class="cart-popover" aria-label="Resumen de la bolsa">
        <div class="cart-popover-heading"><div><span class="eyebrow">TU SELECCIÓN</span><h2>Tu bolsa <span>({{ itemCount }})</span></h2></div><button class="plain-icon" type="button" aria-label="Cerrar bolsa" @click="cartOpen = false">×</button></div>
        <p v-if="!lines.length" class="cart-empty">Todavía no has agregado prendas.<br />Hay algo para cada día.</p>
        <div v-else class="cart-lines">
          <div v-for="line in lines" :key="`${line.id}-${line.sku}`" class="cart-line">
            <img :src="productForLine(line).image" :alt="productForLine(line).imageAlt" />
            <div class="cart-line-copy"><strong>{{ line.name }}</strong><span>{{ line.color }} · {{ line.sku }}</span><span>{{ line.quantity }} × {{ formatPrice(line.price) }}</span></div>
            <button class="plain-icon remove-line" type="button" :aria-label="`Quitar ${line.name}`" @click="remove(line.id, line.sku)">×</button>
          </div>
          <div class="cart-subtotal"><span>Subtotal</span><strong>{{ formatPrice(subtotal) }}</strong></div>
        </div>
        <RouterLink class="button button-dark cart-continue" :to="{ name: 'home' }" @click="cartOpen = false">Seguir explorando</RouterLink>
      </aside>
    </Transition>
    <Transition name="toast"><div v-if="toast" class="toast-message" role="status">{{ toast }}<button type="button" aria-label="Cerrar aviso" @click="toast = ''">×</button></div></Transition>
  </div>
</template>
