<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import RelatedProducts from '../components/products/RelatedProducts.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAppStore } from '../stores/store.js'
const route = useRoute() // sirve para acceder a la ruta actual y sus parámetros desde el script
//RouterLink se usa mas para navegar a otras rutas desde el template, Se utiliza cuando quieres cambiar de página mediante un enlace o botón en el HTML. ejemplo <RouterLink :to="{ name: 'home' }">Inicio</RouterLink> para ir a la página de inicio (MENU DE NAVEGACION)
const router = useRouter() // sirve para navegar a otras rutas desde el script, Se utiliza cuando quieres cambiar de página mediante una acción o condición dentro de JavaScript. ejemplo router.push({ name: 'home' }) para ir a la página de inicio
// INICIALIZACIÓN DE STORES Y COMPOSABLES
const appStore = useAppStore()
const formatPrice = appStore.formatPrice
const storeIdentity = appStore.storeIdentity
const { lines, favorites, favoritePending, favoriteError, itemCount, subtotal, add, remove, productForLine, toggleFavorite } = useShoppingBag()
// ESTADOS LOCALES
const quantity = ref(1) // cantidad que se quiere comprar; comienza en 1
const activeImage = ref(0) //activeImage
const toast = ref('') //texto del aviso temporal, por ejemplo, tras agregar un producto.
let toastTimer // identificador del temporizador que oculta el aviso. Se usa con window.setTimeout y se limpia al salir de la vista.
const apiProduct = computed(() => appStore.productos.detalle) // producto de detalle cargado en appStore.productos
const options = computed(() => apiProduct.value?.opciones ?? []) //opciones disponibles del producto, como color y talla; si todavía no existen, devuelve una lista vacía.
const selectedOptionIds = ref({})
const isColorOption = (option) => option?.tipo?.toLocaleLowerCase('es') === 'color'
  || option?.nombre?.toLocaleLowerCase('es').includes('color')
const colorOption = computed(() => options.value.find(isColorOption))
const sizeOption = computed(() => options.value.find((option) => /talla|tama|size/i.test(option.nombre ?? '')))
function selectedValueFor(option) {
  return option?.valores?.find((value) => String(value.id) === String(selectedOptionIds.value[option.nombre])) ?? null
}
const selectedColorValueId = computed(() => selectedValueFor(colorOption.value)?.id ?? null)
const selectedColor = computed(() => selectedValueFor(colorOption.value)?.valor ?? '')
const selectedSize = computed(() => selectedValueFor(sizeOption.value)?.valor ?? '')
const selectedOptionValueIds = computed(() => options.value
  .map((option) => selectedOptionIds.value[option.nombre])
  .filter((id) => id !== undefined && id !== null))
const variants = computed(() => apiProduct.value?.variantes ?? [])
const currentVariant = computed(() => {
  const variant = variants.value.find((item) => selectedOptionValueIds.value.length === options.value.length
    && selectedOptionValueIds.value.every((id) => item.opcion_valor_id?.some((optionId) => String(optionId) === String(id))))
    ?? (options.value.length === 0 ? variants.value[0] : null)
  return variant ? { ...variant, sku: variant.sku, size: selectedSize.value, color: selectedColor.value } : null
})
const gallery = computed(() => {
  const images = apiProduct.value?.productoImagenes ?? []
  if (!images.length) return []

  let colorVariantIds = null
  if (colorOption.value && selectedColorValueId.value !== null) {
    colorVariantIds = new Set(variants.value
      .filter((variant) => variant.opcion_valor_id?.some((id) => String(id) === String(selectedColorValueId.value)))
      .map((variant) => String(variant.id)))
  }

  const colorImages = colorVariantIds
    ? images.filter((image) => image.producto_variante_id != null && colorVariantIds.has(String(image.producto_variante_id)))
    : images.filter((image) => image.producto_variante_id != null)
  const generalImages = images.filter((image) => image.producto_variante_id == null)
  const source = colorImages.length ? colorImages : generalImages
  const ordered = source
    .filter((image) => image.url)
    .map((image, index) => ({ image, index }))
    .sort((a, b) => Number(a.image.orden ?? a.index) - Number(b.image.orden ?? b.index))
  const seen = new Set()
  return ordered
    .map(({ image }) => image)
    .filter((image) => {
      if (seen.has(image.url)) return false
      seen.add(image.url)
      return true
    })
})
const initialGalleryIndex = computed(() => {
  const primaryIndex = gallery.value.findIndex((image) => image.is_primary)
  return primaryIndex >= 0 ? primaryIndex : 0
})
const product = computed(() => {
  const source = apiProduct.value
  if (!source) return null
  const variant = currentVariant.value
  const image = gallery.value[activeImage.value]?.url ?? gallery.value[initialGalleryIndex.value]?.url ?? ''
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
const relatedProducts = computed(() => appStore.productos.relacionados ?? [])
const category = computed(() => product.value?.category ?? null)
const selectedSku = computed(() => currentVariant.value?.sku ?? '')
const discount = computed(() => {
  if (!product.value?.previousPrice || product.value.previousPrice <= product.value.price) return 0
  return Math.round((1 - product.value.price / product.value.previousPrice) * 100)
})
const stock = computed(() => Number(currentVariant.value?.stock ?? 0))
const maxQuantity = computed(() => Math.min(10, stock.value))
const lowStock = computed(() => stock.value > 0 && stock.value < 8)

watch(() => route.params.slug, (slug) => {
  if (slug) {
    appStore.productos.fetchProductoPorSlug(String(slug))
    appStore.productos.fetchProductosRelacionados(String(slug))
  }
}, { immediate: true })

function setOptionsFromVariant(productData, variant) {
  selectedOptionIds.value = Object.fromEntries((productData.opciones ?? []).map((option) => {
    const matchingId = variant?.opcion_valor_id?.find((id) => option.valores?.some((value) => String(value.id) === String(id)))
    return [option.nombre, matchingId ?? option.valores?.[0]?.id ?? null]
  }))
}

let initializedDetail = null
watch(
  () => [apiProduct.value, route.query.variante],
  ([loadedProduct, requestedSku]) => {
    if (!loadedProduct) return
    const productVariants = loadedProduct.variantes ?? []
    const inStock = productVariants.filter((variant) => Number(variant.stock ?? 0) > 0)
    const requestedVariant = productVariants.find((variant) => variant.sku === String(requestedSku ?? ''))

    if (loadedProduct !== initializedDetail) {
      initializedDetail = loadedProduct
      const initialVariant = inStock.find((variant) => variant.is_default === true || variant.is_default === 1)
        ?? (requestedVariant && Number(requestedVariant.stock ?? 0) > 0 ? requestedVariant : null)
        ?? inStock[0]
        ?? requestedVariant
        ?? productVariants[0]
        ?? null
      setOptionsFromVariant(loadedProduct, initialVariant)
      activeImage.value = 0
      quantity.value = 1
      return
    }

    // Un SKU nuevo en la URL puede venir de un enlace externo. Los cambios hechos
    // desde los selectores ya coinciden con currentVariant y no reinician la galería.
    if (requestedVariant && requestedVariant.sku !== currentVariant.value?.sku) {
      setOptionsFromVariant(loadedProduct, requestedVariant)
      quantity.value = 1
    }
  },
  { immediate: true },
)

watch(selectedColorValueId, () => {
  activeImage.value = initialGalleryIndex.value
}, { flush: 'post' })

watch(
  selectedSku,
  (sku) => {
    if (!product.value || !sku || route.query.variante === sku) return
    router.replace({ query: { ...route.query, variante: sku } })
  },
  { flush: 'post' },
)

function optionValueIsAvailable(option, value) {
  const hasStock = (variant) => Number(variant.stock ?? 0) > 0

  // Los colores disponibles dependen de sus variantes con stock.
  if (isColorOption(option)) {
    return variants.value.some((variant) => variant.opcion_valor_id?.some((id) => String(id) === String(value.id)) && hasStock(variant))
  }

  const otherSelectedIds = options.value
    .filter((otherOption) => otherOption.nombre !== option.nombre)
    .map((otherOption) => selectedOptionIds.value[otherOption.nombre])
    .filter((id) => id !== undefined)

  return variants.value.some((variant) => hasStock(variant)
    && variant.opcion_valor_id?.some((id) => String(id) === String(value.id))
    && otherSelectedIds.every((id) => variant.opcion_valor_id?.some((optionId) => String(optionId) === String(id))))
}

function selectOption(option, value) {
  if (!optionValueIsAvailable(option, value)) return

  const selectedIds = options.value
    .filter((otherOption) => otherOption.nombre !== option.nombre)
    .map((otherOption) => selectedOptionIds.value[otherOption.nombre])
    .filter((id) => id !== undefined)
  const candidates = variants.value.filter((variant) => variant.opcion_valor_id?.some((id) => String(id) === String(value.id)))
  const variant = candidates.find((candidate) => selectedIds.every((id) => candidate.opcion_valor_id?.some((optionId) => String(optionId) === String(id))) && Number(candidate.stock ?? 0) > 0)
    ?? candidates.find((candidate) => Number(candidate.stock ?? 0) > 0)
  if (!variant) return

  setOptionsFromVariant(apiProduct.value, variant)
}

function notify(message) {
  toast.value = message
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => (toast.value = ''), 2600)
}

async function onFavorite(id) {
  try {
    await toggleFavorite(id)
  } catch {
    notify(favoriteError.value || 'No se pudo actualizar tu lista de favoritos.')
  }
}

async function addToBag() {
  if (!product.value || !currentVariant.value) return
  const orderedQuantity = Math.min(maxQuantity.value, Math.max(1, Number(quantity.value) || 1))
  quantity.value = orderedQuantity
  try {
    await add(product.value, orderedQuantity, currentVariant.value.id)
    notify(`${product.value.name} se agregó a tu bolsa`)
  } catch (error) {
    notify(error.response?.data?.errors?.cantidad?.[0]
      ?? error.response?.data?.errors?.variante_id?.[0]
      ?? 'No se pudo agregar este producto. Revisa su disponibilidad.')
  }
}

onBeforeUnmount(() => {
  window.clearTimeout(toastTimer)
  appStore.productos.cancelDetalle()
  appStore.productos.cancelRelacionados()
})
</script>

<template>
  <div class="storefront detail-storefront">
    <AppHeader
      :cart-count="itemCount"
      :favorite-count="favorites.length"
      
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
            <img
              v-if="gallery.length"
              :src="gallery[activeImage]?.url ?? gallery[initialGalleryIndex]?.url"
              :alt="gallery[activeImage]?.alt ?? `${product.imageAlt}${selectedColor ? ` en color ${selectedColor}` : ''} — vista ${activeImage + 1}`"
            />
            <div v-else class="detail-image-fallback" role="img" :aria-label="`Imagen no disponible para ${product.name}`">
              <span>Imagen no disponible</span>
            </div>
            <span v-if="product.badge" class="product-badge">{{ product.badge }}</span>
          </div>
          <div class="detail-thumbnails" role="group" aria-label="Galería del producto">
            <button
              v-for="(image, index) in gallery"
              :key="image.id ?? image.url"
              class="detail-thumbnail"
              :class="{ 'is-active': activeImage === index }"
              type="button"
              :aria-label="`Mostrar imagen ${index + 1} de ${gallery.length}`"
              :aria-pressed="activeImage === index"
              @click="activeImage = index"
            ><img :src="image.url" :alt="image.alt ?? ''" loading="lazy" /></button>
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
            <legend>
              {{ option.nombre }}
              <span>
                {{ selectedValueFor(option)?.valor }}
                <small v-if="isColorOption(option) && (selectedValueFor(option)?.color_hex ?? selectedValueFor(option)?.hex)">{{ selectedValueFor(option)?.color_hex ?? selectedValueFor(option)?.hex }}</small>
              </span>
            </legend>
            <div v-if="isColorOption(option)" class="detail-swatches">
              <button
                v-for="value in option.valores"
                :key="value.id"
                class="detail-swatch"
                :class="{ 'is-selected': String(selectedOptionIds[option.nombre]) === String(value.id) }"
                :style="{ '--swatch-color': value.color_hex || 'transparent' }"
                type="button"
                :aria-label="`${value.valor}${value.color_hex ? `, ${value.color_hex}` : ''}`"
                :title="`${value.valor}${value.color_hex ? ` · ${value.color_hex}` : ''}`"
                :aria-pressed="String(selectedOptionIds[option.nombre]) === String(value.id)"
                :disabled="!optionValueIsAvailable(option, value)"
                @click="selectOption(option, value)"
              ></button>
            </div>
            <div v-else class="detail-sizes">
              <button
                v-for="value in option.valores"
                :key="value.id"
                class="detail-size"
                :class="{ 'is-selected': String(selectedOptionIds[option.nombre]) === String(value.id) }"
                type="button"
                :aria-pressed="String(selectedOptionIds[option.nombre]) === String(value.id)"
                :disabled="!optionValueIsAvailable(option, value)"
                @click="selectOption(option, value)"
              >{{ value.valor }}</button>
            </div>
          </fieldset>

          <div class="detail-buy-row">
            <label class="quantity-control"><span class="sr-only">Cantidad</span>
              <button type="button" aria-label="Restar una unidad" :disabled="quantity <= 1" @click="quantity = Math.max(1, quantity - 1)">−</button>
              <input v-model.number="quantity" type="number" min="1" :max="maxQuantity" aria-label="Cantidad" @change="quantity = Math.min(maxQuantity, Math.max(1, Number(quantity) || 1))" />
              <button type="button" aria-label="Sumar una unidad" :disabled="quantity >= maxQuantity" @click="quantity = Math.min(maxQuantity, quantity + 1)">+</button>
            </label>
            <button class="button button-dark detail-add-button" type="button" :disabled="!currentVariant || stock < 1" @click="addToBag">Agregar a la bolsa</button>
          </div>
          <p v-if="lowStock" class="low-stock-badge" role="status">
            {{ stock === 1 ? 'Última unidad disponible' : `Últimas ${stock} unidades disponibles` }}
          </p>
          <p class="detail-stock"><span class="stock-dot"></span>{{ stock > 0 ? `${stock} disponibles en esta variante` : 'Agotado' }}</p>
          <div class="detail-shipping">
            <div><span class="shipping-icon" aria-hidden="true">↗</span><p><strong>Envío de demostración</strong><br />Entrega estimada en 2–5 días hábiles.</p></div>
            <div><span class="shipping-icon" aria-hidden="true">↺</span><p><strong>Cambios simples</strong><br />Solicítalos dentro de los primeros 30 días.</p></div>
          </div>
          <details class="detail-description-more"><summary>Descripción y cuidado</summary><p>{{ product.description || `Una pieza de ${product.brand}, pensada para combinar con lo que ya tienes.` }} Lavar con colores similares y seguir las indicaciones de la etiqueta.</p></details>
        </div>
      </section>
    </main>



    <main v-else-if="appStore.productos.detalleLoading" class="detail-not-found page-wrap" aria-live="polite">
      <span class="eyebrow">NOMA · TIENDA</span>
      <h1>Cargando producto…</h1>
    </main>

    <main v-else-if="appStore.productos.detalleError" class="detail-not-found page-wrap" role="alert">
      <span class="eyebrow">NOMA · TIENDA</span>
      <h1>No pudimos cargar este producto.</h1>
      <p>{{ appStore.productos.detalleError }}</p>
      <button class="button button-dark" type="button" @click="appStore.productos.fetchProductoPorSlug(String(route.params.slug))">Volver a intentar</button>
    </main>

    <main v-else class="detail-not-found page-wrap">
      <span class="eyebrow">NOMA · TIENDA DE DEMOSTRACIÓN</span>
      <h1>No encontramos este producto.</h1>
      <p>Puede que ya no esté disponible en esta selección.</p>
      <RouterLink class="button button-dark" :to="{ name: 'home' }">Volver a la tienda</RouterLink>
    </main>

    <RelatedProducts
      v-if="product && relatedProducts.length"
      :products="relatedProducts"
      :favorites="favorites"
      :favorite-pending="favoritePending"
      @favorite="onFavorite"
    />

    <footer class="detail-footer"><div class="page-wrap"><RouterLink class="wordmark" :to="{ name: 'home' }"><span class="wordmark-mark">{{ storeIdentity.mark }}</span>{{ storeIdentity.name }}</RouterLink><span>Ropa para todos los días.</span><RouterLink :to="{ name: 'home' }">Seguir explorando</RouterLink></div></footer>
    <Transition name="toast"><div v-if="toast" class="toast-message" role="status">{{ toast }}<button type="button" aria-label="Cerrar aviso" @click="toast = ''">×</button></div></Transition>
  </div>
</template>
