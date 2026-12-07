import { computed, ref } from 'vue'
import { useAppStore } from '../stores/store'

const readSaved = (key, fallback) => {
  if (typeof localStorage === 'undefined') return fallback
  try {
    return JSON.parse(localStorage.getItem(key) || 'null') ?? fallback
  } catch {
    return fallback
  }
}

const savedLines = readSaved('noma-demo-cart', [])
const savedFavorites = readSaved('noma-demo-favorites', [])
const lines = ref(Array.isArray(savedLines)
  ? savedLines.filter((line) => line && typeof line.id === 'string' && typeof line.sku === 'string')
    .map((line) => ({ ...line, quantity: Math.max(1, Math.floor(Number(line.quantity) || 1)) }))
  : [])
const favorites = ref(Array.isArray(savedFavorites) ? savedFavorites : [])

function persist(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    // The in-memory demo state remains usable when browser storage is unavailable.
  }
}

export function useShoppingBag() {
  const appStore = useAppStore()
  const itemCount = computed(() => lines.value.reduce((sum, line) => sum + (Number(line.quantity) || 0), 0))
  const subtotal = computed(() =>
    lines.value.reduce((sum, line) => sum + line.price * line.quantity, 0),
  )

  function add(product, quantity = 1, sku = product.sku) {
    const amount = Math.max(1, Math.floor(Number(quantity) || 1))
    const existing = lines.value.find((line) => line.id === product.id && line.sku === sku)
    lines.value = existing
      ? lines.value.map((line) =>
          line.id === product.id && line.sku === sku
            ? { ...line, ...product, sku, quantity: line.quantity + amount }
            : line,
        )
      : [...lines.value, { ...product, sku, quantity: amount }]
    persist('noma-demo-cart', lines.value)
  }

  function updateQuantity(id, sku, quantity) {
    const amount = Math.max(1, Math.floor(Number(quantity) || 1))
    lines.value = lines.value.map((line) =>
      line.id === id && line.sku === sku ? { ...line, quantity: amount } : line,
    )
    persist('noma-demo-cart', lines.value)
  }

  function remove(id, sku) {
    lines.value = lines.value.filter((line) => line.id !== id || line.sku !== sku)
    persist('noma-demo-cart', lines.value)
  }

  function clear() {
    lines.value = []
    persist('noma-demo-cart', lines.value)
  }

  function toggleFavorite(id) {
    favorites.value = favorites.value.includes(id)
      ? favorites.value.filter((item) => item !== id)
      : [...favorites.value, id]
    persist('noma-demo-favorites', favorites.value)
  }

  function productForLine(line) {
    return appStore.productos.items.find((product) => product.id === line.id) ?? line
  }

  return { lines, favorites, itemCount, subtotal, add, updateQuantity, remove, clear, toggleFavorite, productForLine }
}
