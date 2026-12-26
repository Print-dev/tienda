import api from './api'

export function getCheckoutSummary(params = {}) {
  return api.get('/checkout', { params })
}

export function createOrder(payload) {
  return api.post('/pedidos', payload)
}

export function getOrders(params = {}) {
  return api.get('/pedidos', { params })
}

export function getOrder(orderNumber) {
  return api.get(`/pedidos/${encodeURIComponent(orderNumber)}`)
}
