<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import CatalogFilters from '../components/catalog/CatalogFilters.vue'
import ProductCard from '../components/products/ProductCard.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAppStore, formatPrice } from '../stores/store.js'

const route = useRoute()
const router = useRouter()
const appStore = useAppStore()
const colorsForProduct = appStore.colorsForProduct
const categorias = appStore.categorias.items
const productosStore = appStore.productos // acceder a funciones y propiedades del store de productos
const productos = productosStore.items
onMounted(() => productosStore.fetchProducts())
//console.log("param slug > ", route.params.slug);
const { favorites, itemCount, toggleFavorite } = useShoppingBag()
const initialCategory = () => categorias.some((category) => category.slug === route.params.slug) ? route.params.slug : '' // ejem: polos, ropa, zapatillas, etc
const filters = ref({ category: initialCategory(), subcategory: '', search: '', minPrice: '', maxPrice: '', brands: [], sizes: [], colors: [], sort: 'relevance' })
const filtersOpen = ref(false)
const visibleLimit = ref(4)
const toast = ref('')
let toastTimer

// CATEGORIAS Y SUBCATEGORIAS
// construye una lista de categorías y añade a cada una sus subcategorías, eliminando duplicados
const categoryOptions = computed(() => categorias.map((category) => ({
  ...category, //copia sus propiedades, como name y slug.
  // ejemplo: 
 /*  const category = {
      name: 'Polos',
      slug: 'polos',
      subcategories: ['Urbano', 'Clásico'],
    } */
   /* 
   const productos = [
  { nombre: 'Polo urbano', categoria: { slug: 'polos' }, subcategory: 'Urbano' },
  { nombre: 'Polo clásico', categoria: { slug: 'polos' }, subcategory: 'Clásico' },
  { nombre: 'Otro polo urbano', categoria: { slug: 'polos' }, subcategory: 'Urbano' },
  { nombre: 'Bolso', categoria: { slug: 'accesorios' }, subcategory: 'Bolsos' },
  { nombre: 'Polo sin subcategoría', categoria: { slug: 'polos' }, subcategory: '' },
] */
  subcategories: [...new Set(
    productos.
    filter((product) => product.categoria?.slug === category.slug) // filtra todos los que contenga el slug polos, el bolso no, asi que solo tendriamos 4 elementos
    .map((product) => product.subcategory) // extrae solo subcategorias: ['Urbano', 'Clásico', 'Urbano', '']
    .filter(Boolean))], // elimina el valor vacio: '', asi que solo tendriamos ['Urbano', 'Clásico', 'Urbano']
    // y con Set eliminamos duplicados, asi que solo tendriamos ['Urbano', 'Clásico']
  // practicamente esto solamente filtra los productos que pertenecen a la categoria actual y luego extrae sus subcategorias, eliminando duplicados con Set y filtrando los valores nulos o vacios con filter(Boolean)
  // ejemplo de resultado: { name: 'Polos', slug: 'polos', subcategories: ['Urbano', 'Clásico'] }
})))
//ME QUEDE ACAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA , SOLO QUEDA REVISAR ESTE CODIGO APARTIR DE ABAJO
// OPCION PARA FILTRAR POR MARCA
const brandOptions = computed(() => [...new Set(productos.map((product) => product.marca?.nombre).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'es')))
// OPCION PARA FILTRAR POR TALLA (no color)
function sizesForProduct(product) {
  // ejemplo: product.opciones = [{ nombre: 'Talla', valores: [{ valor: 'S' }, { valor: 'M' }] }, { nombre: 'Color', valores: [{ valor: 'Rojo' }, { valor: 'Azul' }] }]
  const sizeOption = product.opciones?.find((option) => option.nombre?.toLocaleLowerCase('es') === 'talla')
  // si encuentra la opción de talla, devuelve un array con los valores de talla, filtrando los valores nulos o vacios. Si no encuentra la opción de talla, devuelve un array vacío.
  return sizeOption?.valores?.map((value) => value.valor).filter(Boolean) ?? []
  // RESULTADNO: ['S', 'M'] o [] si no tiene tallas
}

// AQUI SOLO FILTRAMOS LAS TALLAS OBTENIDAS DE LA FUNCION SIZEFORPRODUCT Y LA COMPARAMOS CON EL ORDEN DEFINIDO EN EL ARRAY ORDER, PARA QUE SI HAY TALLAS DISPONIBLES, SE MUESTREN EN EL ORDEN DEFINIDO, Y SI NO HAY TALLAS DISPONIBLES, NO SE MUESTREN.
const sizeOptions = computed(() => {
  const order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '28', '30', '32', '34', '36', '37', '38', '39', '40', '41', '42', 'Única']
  const present = new Set(productos.flatMap(sizesForProduct))
  return order.filter((size) => present.has(size))
})
// aqui solo filtramos los colores disponibles de los productos, eliminando duplicados y ordenandolos alfabeticamente
const colorOptions = computed(() => [...new Set(productos.flatMap(colorsForProduct))].sort((a, b) => a.localeCompare(b, 'es')))
// aqui obtenemos la categoria actual segun el slug de la ruta, si no existe, devuelve null
const category = computed(() => categorias.find((item) => item.slug === route.params.slug) ?? null)

const pageTitle = computed(() => category.slug ?? (route.params.slug === 'novedades' ? 'Novedades' : route.params.slug === 'ropa' ? 'Toda la ropa' : 'Todos los productos'))
const pageIntro = computed(() => category.descripcion ?? 'Encuentra prendas para acompañar tus días, a tu propio ritmo.')

const filteredProducts = computed(() => {
  const selected = filters.value
  const term = selected.search.trim().toLocaleLowerCase('es')
  let result = productos.filter((product) => {
    //ME QUEDE ACAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA REVISAR LO DE ABAJO Q COINCIDA CADA NOMBRE, MARCA,COLOR, ETC
    const matchesSearch = !term || [product.nombre, product.marca, product.color, product.categoria, product.subcategoria, product.descripcion]
      .some((value) => value?.toLocaleLowerCase('es').includes(term))
    const matchesCategory = !selected.category || product.categoria === selected.category
    const matchesSubcategory = !selected.subcategory || product.subcategory === selected.subcategory
    const minimum = selected.minPrice === '' ? null : Number(selected.minPrice)
    const maximum = selected.maxPrice === '' ? null : Number(selected.maxPrice)
    const matchesPrice = (minimum === null || product.price >= minimum) && (maximum === null || product.price <= maximum)
    const matchesBrand = !selected.brands.length || selected.brands.includes(product.brand)
    const matchesSize = !selected.sizes.length || selected.sizes.some((size) => sizesForProduct(product).includes(size))
    const matchesColor = !selected.colors.length || selected.colors.some((color) => colorsForProduct(product).includes(color))
    return matchesSearch && matchesCategory && matchesSubcategory && matchesPrice && matchesBrand && matchesSize && matchesColor
  })

  if (selected.sort === 'price-asc') result = [...result].sort((a, b) => a.price - b.price)
  if (selected.sort === 'price-desc') result = [...result].sort((a, b) => b.price - a.price)
  if (selected.sort === 'recent') result = [...result].sort((a, b) => (b.createdAt ?? '').localeCompare(a.createdAt ?? ''))
  return result
})
const shownProducts = computed(() => filteredProducts.value.slice(0, visibleLimit.value))
const activeFilters = computed(() => {
  const selected = filters.value
  const result = []
  if (selected.search) result.push({ key: 'search', label: '“' + selected.search + '”' })
  if (selected.category) result.push({ key: 'category', label: categories.find((item) => item.slug === selected.category)?.name ?? selected.category })
  if (selected.subcategory) result.push({ key: 'subcategory', label: selected.subcategory })
  if (selected.minPrice !== '') result.push({ key: 'minPrice', label: 'Desde ' + formatPrice(Number(selected.minPrice) || 0) })
  if (selected.maxPrice !== '') result.push({ key: 'maxPrice', label: 'Hasta ' + formatPrice(Number(selected.maxPrice) || 0) })
  for (const brand of selected.brands) result.push({ key: 'brands', value: brand, label: brand })
  for (const size of selected.sizes) result.push({ key: 'sizes', value: size, label: 'Talla ' + size })
  for (const color of selected.colors) result.push({ key: 'colors', value: color, label: color })
  return result
})

watch(() => route.params.slug, (slug) => {
  filters.value = { ...filters.value, category: categories.some((item) => item.slug === slug) ? slug : '', subcategory: '' }
  visibleLimit.value = 4
})
watch(filteredProducts, () => { visibleLimit.value = 4 })

function notify(message) {
  toast.value = message
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => { toast.value = '' }, 2400)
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
</script>

<template>
  <div class="storefront catalog-storefront">
    <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @toggle-cart="notify('La bolsa estará disponible en una próxima etapa.')" @show-favorites="router.push({ name: 'home', hash: '#recomendados' })" @notify="notify" />
    <main class="catalog-page page-wrap">
      <nav class="breadcrumbs" aria-label="Migas de pan">
        <RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span aria-hidden="true">/</span>
        <span v-if="category" aria-current="page">{{ category.name }}</span><span v-else aria-current="page">{{ pageTitle }}</span>
      </nav>
      <header class="catalog-heading"><div><span class="eyebrow">LA SELECCIÓN NOMA</span><h1>{{ pageTitle }}</h1><p>{{ pageIntro }}</p></div></header>

      <div class="catalog-search-row">
        <label class="catalog-search" for="catalog-search-input"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg><input id="catalog-search-input" v-model="filters.search" type="search" placeholder="Buscar una prenda, marca o color" autocomplete="off"><button v-if="filters.search" type="button" aria-label="Borrar búsqueda" @click="filters.search = ''">×</button></label>
        <button class="catalog-mobile-filter-button" type="button" :aria-expanded="filtersOpen" aria-controls="catalog-filters" @click="filtersOpen = true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>Filtros<span v-if="activeFilters.length" class="catalog-filter-count">{{ activeFilters.length }}</span></button>
      </div>

      <div class="catalog-layout">
        <CatalogFilters id="catalog-filters" :filters="filters" :categories="categoryOptions" :brands="brandOptions" :sizes="sizeOptions" :colors="colorOptions" :open="filtersOpen" @update:filters="applyFilters" @close="filtersOpen = false" @clear="clearFilters" />
        <section class="catalog-results" aria-labelledby="catalog-results-title">
          <div class="catalog-toolbar"><p id="catalog-results-title"><strong>{{ filteredProducts.length }}</strong> {{ filteredProducts.length === 1 ? 'prenda' : 'prendas' }}<span> encontradas</span></p><label class="catalog-sort-label" for="catalog-sort">Ordenar por<select id="catalog-sort" v-model="filters.sort" class="catalog-select catalog-sort"><option value="relevance">Relevancia</option><option value="price-asc">Precio: menor a mayor</option><option value="price-desc">Precio: mayor a menor</option><option value="recent">Más recientes</option></select></label></div>
          <div v-if="activeFilters.length" class="catalog-active-filters" aria-label="Filtros activos"><span>Aplicados:</span><button v-for="(filter, index) in activeFilters" :key="filter.key + '-' + (filter.value || index)" class="catalog-active-chip" type="button" :aria-label="'Quitar filtro ' + filter.label" @click="removeFilter(filter)">{{ filter.label }} <span aria-hidden="true">×</span></button><button class="catalog-clear-inline" type="button" @click="clearFilters">Limpiar todo</button></div>
          <div v-if="shownProducts.length" class="product-grid catalog-product-grid"><ProductCard v-for="product in shownProducts" :key="product.id" :product="product" :favorite="favorites.includes(product.id)" @favorite="toggleFavorite" /></div>
          <div v-else class="catalog-empty-state"><span class="catalog-empty-mark">n.</span><h2>No encontramos prendas con esos filtros</h2><p>Prueba con otra búsqueda o elimina alguno de los filtros aplicados.</p><button class="button button-dark" type="button" @click="clearFilters">Limpiar filtros</button></div>
          <div v-if="shownProducts.length < filteredProducts.length" class="catalog-load-more"><p>Mostrando {{ shownProducts.length }} de {{ filteredProducts.length }} prendas</p><button class="button button-outline" type="button" @click="visibleLimit += 4">Cargar más prendas</button></div>
        </section>
      </div>
    </main>
    <Transition name="menu-fade"><div v-if="toast" class="toast-message" role="status">{{ toast }}</div></Transition>
  </div>
</template>
