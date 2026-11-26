import { computed, ref } from 'vue'
import { demoAccountOrders } from '../data/accountDemo'

const storageKey = 'noma-demo-orders'

function readOrders() {
  if (typeof localStorage === 'undefined') return []
  try {
    const value = JSON.parse(localStorage.getItem(storageKey) || '[]')
    return Array.isArray(value) ? value.filter((order) => order?.order_number) : []
  } catch {
    return []
  }
}

const orders = ref(readOrders())
const allOrders = computed(() => [...orders.value, ...demoAccountOrders]
  .filter((order, index, list) => list.findIndex((item) => item.order_number === order.order_number) === index)
  .sort((a, b) => new Date(b.created_at) - new Date(a.created_at)))

function persist() {
  try {
    localStorage.setItem(storageKey, JSON.stringify(orders.value))
  } catch {
    // Keep the just-created order available for this session.
  }
}

export function useDemoOrders() {
  function createDemoOrder(snapshot) {
    const date = new Date()
    const dateToken = date.toISOString().slice(0, 10).replaceAll('-', '')
    const prefix = `NOMA-${dateToken}-`
    const sequence = orders.value.filter((order) => order.order_number.startsWith(prefix)).length + 1
    const order = {
      ...snapshot,
      order_number: `${prefix}${String(sequence).padStart(3, '0')}`,
      created_at: date.toISOString(),
      status: 'preparing',
      status_history: [{ status: 'received', changed_at: date.toISOString() }, { status: 'preparing', changed_at: date.toISOString() }],
      shipment: null,
    }
    orders.value = [order, ...orders.value]
    persist()
    return order
  }

  function orderByNumber(orderNumber) {
    return allOrders.value.find((order) => order.order_number === orderNumber) ?? null
  }

  function ordersForCustomer(email) {
    const normalized = String(email ?? '').trim().toLocaleLowerCase('es')
    return allOrders.value.filter((order) => order.buyer?.email?.toLocaleLowerCase('es') === normalized)
  }

  return { orders, allOrders, createDemoOrder, orderByNumber, ordersForCustomer }
}
