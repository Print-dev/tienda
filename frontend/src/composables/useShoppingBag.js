import { computed, ref } from 'vue'
import api from '../services/api'
import { useAuthStore } from '../stores/auth'

const CART_KEY = 'noma-cart'
const LEGACY_CART_KEY = 'noma-demo-cart'
const FAVORITES_KEY = 'noma-demo-favorites'
const MAX_GUEST_FAVORITES = 100

function readSaved(key, fallback) {
  if (typeof localStorage === 'undefined') return fallback
  try {
    return JSON.parse(localStorage.getItem(key) || 'null') ?? fallback
  } catch {
    return fallback
  }
}

function persist(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    // El estado en memoria sigue disponible cuando el navegador no permite almacenamiento.
  }
}

function normalizeFavoriteIds(ids) {
  if (!Array.isArray(ids)) return []
  return [...new Set(ids.map(Number).filter((id) => Number.isInteger(id) && id > 0))]
    .slice(0, MAX_GUEST_FAVORITES)
}

function savedGuestFavorites() {
  return normalizeFavoriteIds(readSaved(FAVORITES_KEY, []))
}

function savedGuestItems() {
  const saved = readSaved(CART_KEY, [])
  if (Array.isArray(saved)) {
    return saved
      .filter((line) => Number.isInteger(Number(line?.variante_id)) && Number(line?.variante_id) > 0)
      .map((line) => ({ variante_id: Number(line.variante_id), cantidad: Math.max(1, Math.floor(Number(line.cantidad) || 1)) }))
  }
  return []
}

const guestItems = ref(savedGuestItems())
const lines = ref([])
const favorites = ref(savedGuestFavorites())
const favoriteProducts = ref([])
const favoriteLoading = ref(false)
const favoritePending = ref([])
const favoriteError = ref('')
const summary = ref({ cantidad_items: 0, subtotal: 0, descuento: 0, subtotal_anterior: 0, total: 0 })
const loading = ref(false)
const syncing = ref(false)
const guestCart = ref(true)
const syncRetryPending = ref(false)
const error = ref('')
const notice = ref('')
const itemCount = computed(() => Number(summary.value.cantidad_items) || 0)
const subtotal = computed(() => Number(summary.value.subtotal) || 0)
let initializedMode = null
let initializationRequest = null
let initializedFavoritesMode = null
let favoriteInitializationRequest = null
let favoriteGeneration = 0

function mapLine(line) {
  const options = line.variante?.opciones ?? []
  return {
    id: line.id ?? `guest-${line.variante_id}`,
    serverItemId: line.id ?? null,
    variantId: Number(line.variante_id),
    sku: line.variante?.sku ?? '',
    quantity: Number(line.cantidad) || 1,
    name: line.producto?.nombre ?? 'Producto no disponible',
    slug: line.producto?.slug ?? '',
    brand: line.producto?.marca ?? '',
    image: line.producto?.imagen ?? '',
    imageAlt: line.producto?.alt ?? line.producto?.nombre ?? '',
    label: line.variante?.etiqueta ?? 'Variante no disponible',
    size: options.find((option) => /talla|tama|size/i.test(option.nombre ?? ''))?.valor ?? '',
    color: options.find((option) => /color/i.test(option.nombre ?? ''))?.valor ?? '',
    price: Number(line.precio_vigente) || 0,
    previousPrice: line.precio_anterior == null ? null : Number(line.precio_anterior),
    previousLineTotal: line.subtotal_anterior == null ? null : Number(line.subtotal_anterior),
    lineSubtotal: Number(line.subtotal) || 0,
    available: Boolean(line.disponible),
    canUpdate: Boolean(line.variante_activa) && Number(line.stock) > 0,
    stock: Number(line.stock) || 0,
    maxQuantity: Number(line.max_cantidad) || 0,
  }
}

function replaceCart(data) {
  lines.value = (data?.items ?? []).map(mapLine)
  summary.value = {
    cantidad_items: Number(data?.cantidad_items) || 0,
    subtotal: Number(data?.subtotal) || 0,
    descuento: Number(data?.descuento) || 0,
    subtotal_anterior: Number(data?.subtotal_anterior) || 0,
    total: Number(data?.total) || 0,
  }
}

function persistGuest() {
  persist(CART_KEY, guestItems.value)
}

function clearGuestStorage() {
  guestItems.value = []
  persistGuest()
  try {
    localStorage.removeItem('noma-cart-sync')
    localStorage.removeItem(LEGACY_CART_KEY)
  } catch {
    // El estado reactivo sigue actualizado.
  }
}

function clearGuestFavoritesStorage() {
  try {
    localStorage.removeItem(FAVORITES_KEY)
  } catch {
    // Los favoritos autenticados no deben persistirse como respaldo.
  }
}

function replaceFavorites(data) {
  favorites.value = normalizeFavoriteIds(data?.ids)
  favoriteProducts.value = (data?.productos ?? [])
    .filter((item) => item?.producto?.id != null)
    .map((item) => ({ ...item.producto, disponible: Boolean(item.disponible) }))
}

function restoreGuestFavorites() {
  favoriteGeneration += 1
  initializedFavoritesMode = 'guest'
  favoriteInitializationRequest = null
  favoriteLoading.value = false
  favorites.value = savedGuestFavorites()
  favoriteProducts.value = []
  favoritePending.value = []
  favoriteError.value = ''
}

async function initializeFavorites(isAuthenticated = useAuthStore().isAuthenticated, force = false) {
  const mode = isAuthenticated ? 'account' : 'guest'
  if (mode === 'guest') {
    if (initializedFavoritesMode !== 'guest') restoreGuestFavorites()
    return
  }
  if (!force && initializedFavoritesMode === 'account') return
  if (favoriteInitializationRequest) return favoriteInitializationRequest

  const generation = favoriteGeneration
  favoriteLoading.value = true
  favoriteError.value = ''
  favoriteInitializationRequest = (async () => {
    try {
      const guestIds = savedGuestFavorites()
      const response = guestIds.length
        ? await api.post('/favoritos/sincronizar', { ids: guestIds })
        : await api.get('/favoritos')
      if (generation !== favoriteGeneration) return
      replaceFavorites(response.data.data)
      if (guestIds.length) clearGuestFavoritesStorage()
      initializedFavoritesMode = 'account'
    } catch (err) {
      if (generation !== favoriteGeneration) return
      if (err.response?.status === 401) {
        const authStore = useAuthStore()
        authStore.user = null
        authStore.initialized = true
        restoreGuestFavorites()
      }
      favoriteError.value = 'No se pudieron cargar tus favoritos. Inténtalo de nuevo.'
      throw err
    } finally {
      if (generation === favoriteGeneration) {
        favoriteLoading.value = false
        favoriteInitializationRequest = null
      }
    }
  })()
  return favoriteInitializationRequest
}

function isFavoritePending(id) {
  return favoritePending.value.includes(Number(id))
}

async function loadGuestCart() {
  guestCart.value = true
  error.value = ''
  if (!guestItems.value.length) {
    replaceCart({})
    return
  }

  loading.value = true
  try {
    const { data } = await api.post('/carrito/consultar', { items: guestItems.value })
    replaceCart(data.data)
  } catch (err) {
    error.value = err.response?.status === 422
      ? 'Revisa las cantidades de los productos de tu bolsa.'
      : 'No se pudo actualizar la información de tu bolsa.'
    throw err
  } finally {
    loading.value = false
  }
}

async function migrateLegacyGuestCart() {
  if (guestItems.value.length) return
  const legacy = readSaved(LEGACY_CART_KEY, [])
  if (!Array.isArray(legacy) || !legacy.length) return

  const resolved = []
  try {
    for (const line of legacy) {
      if (!line?.slug || !line?.sku) throw new Error('Artículo anterior sin referencia de variante.')
      const { data } = await api.get(`/productos/${encodeURIComponent(line.slug)}`)
      const variant = data.data?.variantes?.find((item) => item.sku === line.sku)
      if (!variant?.id) throw new Error('No se encontró una variante anterior de la bolsa.')
      resolved.push({
        variante_id: Number(variant.id),
        cantidad: Math.max(1, Math.floor(Number(line.quantity) || 1)),
      })
    }
  } catch {
    error.value = 'No se pudo recuperar una bolsa guardada anteriormente. Conservamos esos datos en este navegador.'
    return
  }

  const merged = new Map()
  for (const item of resolved) {
    merged.set(item.variante_id, (merged.get(item.variante_id) ?? 0) + item.cantidad)
  }
  guestItems.value = [...merged].map(([variante_id, cantidad]) => ({ variante_id, cantidad }))
  persistGuest()
  try {
    localStorage.removeItem(LEGACY_CART_KEY)
  } catch {
    // La nueva bolsa ya quedó guardada.
  }
}

async function loadAccountCart() {
  loading.value = true
  error.value = ''
  notice.value = ''
  try {
    const { data } = await api.get('/carrito')
    replaceCart(data.data)
    notice.value = cartAdjustmentNotice(data.ajustes)
    guestCart.value = false
  } catch (err) {
    if (err.response?.status === 401) await handleCartUnauthorized()
    error.value = 'No se pudo cargar el carrito de tu cuenta.'
    throw err
  } finally {
    loading.value = false
  }
}

async function handleCartUnauthorized() {
  const authStore = useAuthStore()
  authStore.user = null
  authStore.initialized = true
  clearAuthenticatedCart()
  await loadGuestCart().catch(() => {})
}

async function accountRequest(request) {
  try {
    const response = await request()
    replaceWithServerResponse(response)
    initializedMode = 'account'
  } catch (err) {
    if (err.response?.status === 401) await handleCartUnauthorized()
    throw err
  }
}

function cartAdjustmentNotice(excedidos = [], ajustes = []) {
  const count = (excedidos?.length ?? 0) + (ajustes?.length ?? 0)
  if (!count) return ''
  return `${count} ${count === 1 ? 'producto se ajustó' : 'productos se ajustaron'} por disponibilidad o stock.`
}

async function synchronizeGuestCart() {
  if (!guestItems.value.length) return loadAccountCart()

  syncing.value = true
  error.value = ''
  notice.value = ''
  try {
    const { data } = await api.post('/carrito/sincronizar', {
      items: guestItems.value.map((line) => ({ ...line })),
    })
    replaceCart(data.data)
    notice.value = cartAdjustmentNotice(data.excedidos)
    guestCart.value = false
    syncRetryPending.value = false
    clearGuestStorage()
  } catch (err) {
    if (err.response?.status === 401) await handleCartUnauthorized()
    guestCart.value = true
    syncRetryPending.value = err.response?.status !== 401
    initializedMode = 'account'
    error.value = 'No se pudo sincronizar la bolsa. Conservamos los productos para volver a intentarlo al iniciar sesión.'
    throw err
  } finally {
    syncing.value = false
  }
}

async function initialize(isAuthenticated = useAuthStore().isAuthenticated) {
  const mode = isAuthenticated ? 'account' : 'guest'
  if (initializedMode === mode) return
  if (initializationRequest) return initializationRequest

  initializationRequest = (async () => {
    try {
      if (mode === 'account') {
        await migrateLegacyGuestCart()
        await synchronizeGuestCart()
      }
      else {
        await migrateLegacyGuestCart()
        await loadGuestCart()
      }
      initializedMode = mode
    } finally {
      initializationRequest = null
    }
  })()
  return initializationRequest
}

function replaceWithServerResponse(response) {
  replaceCart(response.data.data)
  guestCart.value = false
  error.value = ''
}

async function add(product, quantity = 1, variantId) {
  if (!variantId) throw new Error('No se encontró la variante seleccionada.')
  const requestedAmount = Math.min(10, Math.max(1, Math.floor(Number(quantity) || 1)))
  const authStore = useAuthStore()

  const currentQuantity = authStore.isAuthenticated && !guestCart.value
    ? Number(lines.value.find((line) => line.variantId === Number(variantId))?.quantity ?? 0)
    : Number(guestItems.value.find((line) => line.variante_id === Number(variantId))?.cantidad ?? 0)
  const amount = Math.min(requestedAmount, Math.max(0, 10 - currentQuantity))

  if (amount === 0) {
    notice.value = 'Ya tienes el máximo de 10 unidades de esta variante en tu bolsa.'
    return
  }
  notice.value = amount < requestedAmount
    ? 'La cantidad de esta variante se ajustó al máximo de 10 unidades por bolsa.'
    : ''

  if (authStore.isAuthenticated && !guestCart.value) {
    await accountRequest(() => api.post('/carrito/items', { variante_id: variantId, cantidad: amount }))
    return
  }

  const existing = guestItems.value.find((line) => line.variante_id === Number(variantId))
  guestItems.value = existing
    ? guestItems.value.map((line) => line.variante_id === Number(variantId)
        ? { ...line, cantidad: line.cantidad + amount }
        : line)
    : [...guestItems.value, { variante_id: Number(variantId), cantidad: amount }]
  persistGuest()
  initializedMode = 'guest'
  await loadGuestCart()
}

async function updateQuantity(line, quantity) {
  const amount = Math.max(1, Math.floor(Number(quantity) || 1))
  const authStore = useAuthStore()
  if (authStore.isAuthenticated && !guestCart.value) {
    await accountRequest(() => api.patch(`/carrito/items/${line.serverItemId}`, { cantidad: amount }))
    return
  }

  guestItems.value = guestItems.value.map((item) => item.variante_id === line.variantId
    ? { ...item, cantidad: amount }
    : item)
  persistGuest()
  await loadGuestCart()
}

async function remove(line) {
  const authStore = useAuthStore()
  if (authStore.isAuthenticated && !guestCart.value) {
    await accountRequest(() => api.delete(`/carrito/items/${line.serverItemId}`))
    return
  }

  guestItems.value = guestItems.value.filter((item) => item.variante_id !== line.variantId)
  persistGuest()
  await loadGuestCart()
}

async function clear() {
  if (useAuthStore().isAuthenticated && !guestCart.value) {
    await accountRequest(() => api.delete('/carrito'))
    return
  }
  clearGuestStorage()
  replaceCart({})
}

function clearAuthenticatedCart() {
  lines.value = []
  summary.value = { cantidad_items: 0, subtotal: 0, descuento: 0, subtotal_anterior: 0, total: 0 }
  error.value = ''
  notice.value = ''
  syncRetryPending.value = false
  initializedMode = null
}

async function toggleFavorite(id) {
  const productId = Number(id)
  if (!Number.isInteger(productId) || productId < 1 || isFavoritePending(productId)) return

  const authStore = useAuthStore()
  const wasFavorite = favorites.value.includes(productId)
  if (!wasFavorite && !authStore.isAuthenticated && favorites.value.length >= MAX_GUEST_FAVORITES) {
    favoriteError.value = 'Puedes guardar hasta 100 favoritos como invitado.'
    throw new Error(favoriteError.value)
  }

  const previousIds = [...favorites.value]
  const previousProducts = [...favoriteProducts.value]
  favorites.value = wasFavorite
    ? favorites.value.filter((item) => item !== productId)
    : [...favorites.value, productId]
  favoriteProducts.value = wasFavorite
    ? favoriteProducts.value.filter((product) => Number(product.id) !== productId)
    : favoriteProducts.value
  favoriteError.value = ''

  if (!authStore.isAuthenticated) {
    persist(FAVORITES_KEY, favorites.value)
    return
  }

  favoritePending.value = [...favoritePending.value, productId]
  const generation = favoriteGeneration
  try {
    const response = wasFavorite
      ? await api.delete(`/favoritos/${productId}`)
      : await api.post('/favoritos', { producto_id: productId })
    if (generation === favoriteGeneration) replaceFavorites(response.data.data)
  } catch (err) {
    if (generation === favoriteGeneration) {
      if (err.response?.status === 401) {
        authStore.user = null
        authStore.initialized = true
        restoreGuestFavorites()
      } else {
        favorites.value = previousIds
        favoriteProducts.value = previousProducts
      }
      favoriteError.value = 'No se pudo actualizar tu lista de favoritos. Inténtalo de nuevo.'
    }
    throw err
  } finally {
    if (generation === favoriteGeneration) {
      favoritePending.value = favoritePending.value.filter((item) => item !== productId)
    }
  }
}

function clearAuthenticatedFavorites() {
  restoreGuestFavorites()
}

function productForLine(line) {
  return { image: line.image, imageAlt: line.imageAlt }
}

export function useShoppingBag() {
  return {
    lines,
    favorites,
    favoriteProducts,
    favoriteLoading,
    favoritePending,
    favoriteError,
    itemCount,
    subtotal,
    summary,
    loading,
    syncing,
    guestCart,
    syncRetryPending,
    error,
    notice,
    initialize,
    initializeFavorites,
    add,
    updateQuantity,
    remove,
    clear,
    clearAuthenticatedCart,
    toggleFavorite,
    clearAuthenticatedFavorites,
    productForLine,
  }
}
