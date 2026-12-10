<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import CatalogFilters from '../components/catalog/CatalogFilters.vue'
import ProductCard from '../components/products/ProductCard.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAppStore } from '../stores/store.js'

const route = useRoute()
const router = useRouter()
const appStore = useAppStore()
const categoriasStore = appStore.categorias
const productosStore = appStore.productos
const formatPrice = appStore.formatPrice
const categorias = computed(() => categoriasStore.items)
const productos = computed(() => productosStore.items)
const loading = computed(() => productosStore.loading)
const error = computed(() => productosStore.error)
const meta = computed(() => productosStore.meta)
const { favorites, favoritePending, favoriteError, itemCount, toggleFavorite } = useShoppingBag()

const filters = ref({
  category: route.name === 'category' ? String(route.params.slug ?? '') : '',
  subcategory: '',
  search: '',
  minPrice: '',
  maxPrice: '',
  brands: [],
  sizes: [],
  colors: [],
  sort: 'relevance',
})
//console.log("filters -> ", filters);
const filtersOpen = ref(false)
const visibleLimit = ref(4)
const toast = ref('')
let toastTimer

// formato que se recibe de la API: { nombre: '...', slug: '...', children: [ ... ] }
function flattenCategories(nodes, depth = 0) {
  return nodes.flatMap((category) => [
    {
      ...category,
      depth,
    },
    ...flattenCategories(category.children ?? [], depth + 1),
  ])
}

const categoryOptions = computed(() => flattenCategories(categorias.value))
const categoryBySlug = computed(() => new Map(categoryOptions.value.map((item) => [item.slug, item])))
const category = computed(() => categoryBySlug.value.get(String(route.params.slug ?? '')) ?? null)
const pageTitle = computed(() => category.value?.nombre
  ?? (route.params.slug === 'novedades' ? 'Novedades' : route.params.slug === 'ropa' ? 'Toda la ropa' : 'Todos los productos'))
const pageIntro = computed(() => category.value?.descripcion ?? 'Encuentra prendas para acompañar tus días, a tu propio ritmo.')

function findOption(product, kind) {
  const options = product.opciones ?? []
  if (kind === 'color') {
    return options.find((option) => option.tipo?.toLocaleLowerCase('es') === 'color'
      || option.nombre?.toLocaleLowerCase('es').includes('color'))
  }
  return options.find((option) => /talla|tama|size/i.test(option.nombre ?? '')
    || option.tipo?.toLocaleLowerCase('es') === 'size')
}

function colorsForProduct(product) {
  if (Array.isArray(product.colores)) {
    return product.colores.map((color) => color.nombre ?? color.valor).filter(Boolean)
  }
  return (findOption(product, 'color')?.valores ?? []).map((value) => value.valor).filter(Boolean)
}

function sizesForProduct(product) {
  if (Array.isArray(product.tallas)) return product.tallas.map((size) => size.valor ?? size).filter(Boolean)
  return (findOption(product, 'size')?.valores ?? []).map((value) => value.valor).filter(Boolean)
}

const cardProducts = computed(() => productos.value.map((product) => {
  const optionColors = findOption(product, 'color')?.valores ?? []
  const colorValues = Array.isArray(product.colores) && product.colores.length ? product.colores : optionColors
  const priceValue = product.precio_vigente ?? product.price ?? null
  const previousPriceValue = product.precio_anterior ?? product.previousPrice ?? null

  return {
    ...product,
    id: product.id ?? product.slug,
    name: product.nombre ?? product.name ?? 'Producto',
    brand: product.marca?.nombre ?? product.brand?.nombre ?? product.brand ?? '',
    price: priceValue === null || priceValue === '' ? null : Number(priceValue),
    previousPrice: previousPriceValue === null || previousPriceValue === '' ? null : Number(previousPriceValue),
    image: product.imagen ?? product.image ?? '',
    imageAlt: product.alt ?? product.nombre ?? product.name ?? '',
    colores: colorValues.map((value) => ({
      nombre: value.nombre ?? value.valor,
      color_hex: value.color_hex ?? value.hex,
      sku: value.sku,
      imagen: value.imagen ?? value.image,
      alt: value.alt,
    })),
  }
}))

const brandOptions = computed(() => [...new Map(productos.value
  .filter((product) => product.marca?.slug && product.marca?.nombre)
  .map((product) => [product.marca.slug, { slug: product.marca.slug, name: product.marca.nombre }])).values()]
  .sort((a, b) => a.name.localeCompare(b.name, 'es')))

const sizeOptions = computed(() => {
  const present = new Set(productos.value.flatMap(sizesForProduct))
  const order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '28', '30', '32', '34', '36', '37', '38', '39', '40', '41', '42', 'Única']
  const ordered = order.filter((size) => present.has(size))
  const remaining = [...present].filter((size) => !order.includes(size)).sort((a, b) => a.localeCompare(b, 'es'))
  return [...ordered, ...remaining]
})

const colorOptions = computed(() => [...new Set(productos.value.flatMap(colorsForProduct))]
  .sort((a, b) => a.localeCompare(b, 'es')))
const requestParams = computed(() => {
  const selected = filters.value
  const attr = {}
  if (selected.sizes.length) attr.talla = selected.sizes
  if (selected.colors.length) attr.color = selected.colors

  return {
    q: selected.search.trim() || undefined,
    category: selected.category === 'novedades' ? undefined : selected.category || undefined,
    subcategory: selected.subcategory || undefined,
    brand: selected.brands.length ? selected.brands : undefined,
    price_min: selected.minPrice === '' ? undefined : selected.minPrice,
    price_max: selected.maxPrice === '' ? undefined : selected.maxPrice,
    attr: Object.keys(attr).length ? attr : undefined,
    sort: selected.sort === 'relevance' && selected.category === 'novedades'
      ? 'newest'
      : ({ 'price-asc': 'price_asc', 'price-desc': 'price_desc', recent: 'newest' })[selected.sort] ?? 'relevance',
  }
})

const filteredProducts = computed(() => cardProducts.value)

const shownProducts = computed(() => filteredProducts.value.slice(0, visibleLimit.value))
const hasNextPage = computed(() => Number(meta.value?.current_page ?? 1) < Number(meta.value?.last_page ?? 1))
const resultCount = computed(() => Number(meta.value?.total ?? filteredProducts.value.length))
const activeFilters = computed(() => {
  const selected = filters.value
  const result = []
  if (selected.search) result.push({ key: 'search', label: '“' + selected.search + '”' })
  if (selected.category) result.push({ key: 'category', label: categoryBySlug.value.get(selected.category)?.nombre ?? selected.category })
  if (selected.subcategory) result.push({ key: 'subcategory', label: categoryBySlug.value.get(selected.subcategory)?.nombre ?? selected.subcategory })
  if (selected.minPrice !== '') result.push({ key: 'minPrice', label: 'Desde ' + formatPrice(Number(selected.minPrice) || 0) })
  if (selected.maxPrice !== '') result.push({ key: 'maxPrice', label: 'Hasta ' + formatPrice(Number(selected.maxPrice) || 0) })
  for (const brand of selected.brands) result.push({ key: 'brands', value: brand, label: brandOptions.value.find((option) => option.slug === brand)?.name ?? brand })
  for (const size of selected.sizes) result.push({ key: 'sizes', value: size, label: 'Talla ' + size })
  for (const color of selected.colors) result.push({ key: 'colors', value: color, label: color })
  return result
})

let fetchTimer
watch([() => route.name, () => route.params.slug], ([name, slug]) => {
  const categorySlug = name === 'category' ? String(slug ?? '') : ''
  if (filters.value.category !== categorySlug || filters.value.subcategory) {
    filters.value = { ...filters.value, category: categorySlug, subcategory: '' }
  }
})
watch(filters, () => {
  visibleLimit.value = 4
  window.clearTimeout(fetchTimer)
  fetchTimer = window.setTimeout(() => productosStore.fetchProducts(1, requestParams.value), 250)
}, { deep: true })

onMounted(() => {
  categoriasStore.fetchCategories()
  productosStore.fetchProducts(1, requestParams.value)
})

onBeforeUnmount(() => {
  window.clearTimeout(fetchTimer)
  window.clearTimeout(toastTimer)
  productosStore.cancel()
})

function notify(message) {
  toast.value = message
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => { toast.value = '' }, 2400)
}

async function onFavorite(id) {
  try {
    await toggleFavorite(id)
  } catch {
    notify(favoriteError.value || 'No se pudo actualizar tu lista de favoritos.')
  }
}

function applyFilters(next) {
  const categoryChanged = next.category !== filters.value.category
  filters.value = next
  if (!categoryChanged) return
  const target = next.category ? { name: 'category', params: { slug: next.category } } : { name: 'catalog' }
  router.replace(target)
}

function clearFilters() {
  filters.value = { category: '', subcategory: '', search: '', minPrice: '', maxPrice: '', brands: [], sizes: [], colors: [], sort: filters.value.sort }
  filtersOpen.value = false
  if (route.name !== 'catalog') router.replace({ name: 'catalog' })
}

function removeFilter(filter) {
  if (filter.key === 'category') return clearFilters()
  if (['brands', 'sizes', 'colors'].includes(filter.key)) {
    filters.value = { ...filters.value, [filter.key]: filters.value[filter.key].filter((value) => value !== filter.value) }
  } else {
    filters.value = { ...filters.value, [filter.key]: '' }
  }
}

async function loadMore() {
  if (visibleLimit.value < productos.value.length) {
    visibleLimit.value += 4
    return
  }
  if (!hasNextPage.value || loading.value) return
  visibleLimit.value += 4
  await productosStore.fetchProducts(Number(meta.value.current_page) + 1, requestParams.value)
}

function retryLoading() {
  const page = productos.value.length && hasNextPage.value ? Number(meta.value.current_page) + 1 : 1
  productosStore.fetchProducts(page, requestParams.value)
}
</script>

<template>
  <div class="storefront catalog-storefront">
    <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @toggle-cart="notify('La bolsa estará disponible en una próxima etapa.')" @show-favorites="router.push({ name: 'home', hash: '#recomendados' })" @notify="notify" />
    <main class="catalog-page page-wrap">
      <nav class="breadcrumbs" aria-label="Migas de pan">
        <RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span>
        <span v-if="category" aria-current="page">{{ category.nombre }}</span><span v-else aria-current="page">{{ pageTitle }}</span>
      </nav>
      <header class="catalog-heading"><div><span class="eyebrow">LA SELECCIÓN NOMA</span><h1>{{ pageTitle }}</h1><p>{{ pageIntro }}</p></div></header>

      <div class="catalog-search-row">
        <label class="catalog-search" for="catalog-search-input"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg><input id="catalog-search-input" v-model="filters.search" type="search" placeholder="Buscar una prenda, marca o color" autocomplete="off"><button v-if="filters.search" type="button" aria-label="Borrar búsqueda" @click="filters.search = ''">×</button></label>
        <button class="catalog-mobile-filter-button" type="button" :aria-expanded="filtersOpen" aria-controls="catalog-filters" @click="filtersOpen = true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>Filtros<span v-if="activeFilters.length" class="catalog-filter-count">{{ activeFilters.length }}</span></button>
      </div>

      <div class="catalog-layout">
        <CatalogFilters id="catalog-filters" :filters="filters" :categories="categoryOptions" :brands="brandOptions" :sizes="sizeOptions" :colors="colorOptions" :open="filtersOpen" @update:filters="applyFilters" @close="filtersOpen = false" @clear="clearFilters" />
        <section class="catalog-results" aria-labelledby="catalog-results-title">
          <p v-if="error" class="catalog-error" role="alert">{{ error }} <button type="button" class="text-button" @click="retryLoading">Intentar de nuevo</button></p>
          <div class="catalog-toolbar"><p id="catalog-results-title"><strong>{{ resultCount }}</strong> {{ resultCount === 1 ? 'producto' : 'productos' }}<span> encontrados</span></p><label class="catalog-sort-label" for="catalog-sort">Ordenar por<select id="catalog-sort" v-model="filters.sort" class="catalog-select catalog-sort"><option value="relevance">Relevancia</option><option value="price-asc">Precio: menor a mayor</option><option value="price-desc">Precio: mayor a menor</option><option value="recent">Más recientes</option></select></label></div>
          <div v-if="activeFilters.length" class="catalog-active-filters" aria-label="Filtros activos"><span>Aplicados:</span><button v-for="(filter, index) in activeFilters" :key="filter.key + '-' + (filter.value || index)" class="catalog-active-chip" type="button" :aria-label="'Quitar filtro ' + filter.label" @click="removeFilter(filter)">{{ filter.label }} <span aria-hidden="true">×</span></button><button class="catalog-clear-inline" type="button" @click="clearFilters">Limpiar todo</button></div>
          <div v-if="loading && !productos.length" class="catalog-empty-state" aria-live="polite"><span class="catalog-empty-mark">n.</span><h2>Cargando productos</h2><p>Estamos consultando el catálogo.</p></div>
          <div v-else-if="shownProducts.length" class="product-grid catalog-product-grid"><ProductCard v-for="product in shownProducts" :key="product.slug" :product="product" :favorite="favorites.includes(product.id)" :favorite-pending="favoritePending.includes(Number(product.id))" @favorite="onFavorite" /></div>
          <div v-else-if="!loading && !error" class="catalog-empty-state"><span class="catalog-empty-mark">n.</span><h2>No encontramos productos con esos filtros</h2><p>Prueba con otra búsqueda o elimina alguno de los filtros aplicados.</p><button class="button button-dark" type="button" @click="clearFilters">Limpiar filtros</button></div>
          <div v-if="shownProducts.length < productos.length || hasNextPage" class="catalog-load-more"><p>Mostrando {{ shownProducts.length }} de {{ resultCount }} productos</p><button class="button button-outline" type="button" :disabled="loading" @click="loadMore">{{ loading ? 'Cargando…' : 'Cargar más productos' }}</button></div>
        </section>
      </div>
    </main>
    <Transition name="menu-fade"><div v-if="toast" class="toast-message" role="status">{{ toast }}</div></Transition>
  </div>
</template>
