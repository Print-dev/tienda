import { computed, ref } from 'vue'
import api from '../services/api'
import { useAuthStore } from '../stores/auth'

const CART_KEY = 'noma-cart'
const LEGACY_CART_KEY = 'noma-demo-cart'
const SYNC_KEY = 'noma-cart-sync'
const FAVORITES_KEY = 'noma-demo-favorites'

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
const favorites = ref(readSaved(FAVORITES_KEY, []))
const summary = ref({ cantidad_items: 0, subtotal: 0, descuento: 0, subtotal_anterior: 0, total: 0 })
const loading = ref(false)
const syncing = ref(false)
const guestCart = ref(true)
const syncRetryPending = ref(false)
const error = ref('')
const itemCount = computed(() => Number(summary.value.cantidad_items) || 0)
const subtotal = computed(() => Number(summary.value.subtotal) || 0)
let initializedMode = null
let initializationRequest = null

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
    localStorage.removeItem(SYNC_KEY)
    localStorage.removeItem(LEGACY_CART_KEY)
  } catch {
    // El estado reactivo sigue actualizado.
  }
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
  try {
    const { data } = await api.get('/carrito')
    replaceCart(data.data)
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

function createSyncKey() {
  return globalThis.crypto?.randomUUID?.() ?? `${Date.now()}-${Math.random().toString(16).slice(2)}`
}

async function synchronizeGuestCart() {
  if (!guestItems.value.length) return loadAccountCart()

  let pending = readSaved(SYNC_KEY, null)
  if (!pending || !Array.isArray(pending.items)) {
    pending = { clave: createSyncKey(), items: guestItems.value.map((line) => ({ ...line })) }
    persist(SYNC_KEY, pending)
  }

  syncing.value = true
  error.value = ''
  try {
    const { data } = await api.post('/carrito/sincronizar', pending)
    replaceCart(data.data)
    guestCart.value = false
    syncRetryPending.value = false
    clearGuestStorage()
  } catch (err) {
    if (err.response?.status === 401) await handleCartUnauthorized()
    if (err.response?.status === 422 || err.response?.status === 401) {
      guestCart.value = true
      syncRetryPending.value = false
      try { localStorage.removeItem(SYNC_KEY) } catch { /* La siguiente carga generará otra clave. */ }
    } else {
      syncRetryPending.value = true
    }
    error.value = err.response?.status === 422
      ? 'Algunos productos o cantidades cambiaron. Ajusta tu bolsa antes de continuar.'
      : 'No se pudo sincronizar tu bolsa. Conservamos los productos para volver a intentarlo.'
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
  const amount = Math.max(1, Math.floor(Number(quantity) || 1))
  const authStore = useAuthStore()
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
  initializedMode = null
}

function toggleFavorite(id) {
  favorites.value = favorites.value.includes(id)
    ? favorites.value.filter((item) => item !== id)
    : [...favorites.value, id]
  persist(FAVORITES_KEY, favorites.value)
}

function productForLine(line) {
  return { image: line.image, imageAlt: line.imageAlt }
}

export function useShoppingBag() {
  return {
    lines,
    favorites,
    itemCount,
    subtotal,
    summary,
    loading,
    syncing,
    guestCart,
    syncRetryPending,
    error,
    initialize,
    add,
    updateQuantity,
    remove,
    clear,
    clearAuthenticatedCart,
    toggleFavorite,
    productForLine,
  }
}
