export const orderFilters = [
  { id: 'all', label: 'Todos' },
  { id: 'pending', label: 'Pendientes' },
  { id: 'paid', label: 'Pagados' },
  { id: 'processing', label: 'En preparación' },
  { id: 'shipped', label: 'Enviados' },
  { id: 'delivered', label: 'Entregados' },
  { id: 'cancelled', label: 'Cancelados' },
]

export function orderStatus(order) {
  const status = order.estado ?? order.status
  const labels = {
    pending: ['Pendiente', 'pending'],
    paid: ['Pagado', 'paid'],
    processing: ['En preparación', 'preparing'],
    shipped: ['Enviado', 'shipped'],
    delivered: ['Entregado', 'delivered'],
    cancelled: ['Cancelado', 'cancelled'],
    refunded: ['Reembolsado', 'cancelled'],
  }
  const [label, tone] = labels[status] ?? ['Pendiente', 'pending']
  return { label, tone }
}

export function orderMatchesFilter(order, filter) {
  if (filter === 'all') return true
  if (filter === 'paid') return (order.pago_estado ?? order.payment?.status) === 'paid'
  return (order.estado ?? order.status) === filter
}

export function orderQuantity(order) {
  return Number(order.cantidad_items) || (order.items ?? []).reduce((sum, item) => sum + (Number(item.cantidad ?? item.quantity) || 0), 0)
}

export function dateForOrder(value, options = { dateStyle: 'medium' }) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('es-PE', options).format(new Date(value))
}

export function paymentLabel(order) {
  const status = order.pago_estado ?? order.payment?.status
  if (status === 'paid') return 'Pago confirmado'
  if (status === 'failed') return 'Pago fallido'
  return 'Pago pendiente'
}
