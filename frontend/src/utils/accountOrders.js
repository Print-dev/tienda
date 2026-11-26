export const orderFilters = [
  { id: 'all', label: 'Todos' },
  { id: 'pending', label: 'Pendientes' },
  { id: 'paid', label: 'Pagados' },
  { id: 'preparing', label: 'En preparación' },
  { id: 'shipped', label: 'Enviados' },
  { id: 'delivered', label: 'Entregados' },
  { id: 'cancelled', label: 'Cancelados' },
]

export function orderStatus(order) {
  if (order.status === 'cancelled') return { label: 'Cancelado', tone: 'cancelled' }
  if (order.status === 'delivered') return { label: 'Entregado', tone: 'delivered' }
  if (order.status === 'in_transit' || order.status === 'shipped') return { label: 'Enviado', tone: 'shipped' }
  if (order.status === 'preparing') return { label: 'En preparación', tone: 'preparing' }
  if (order.payment?.status === 'paid' && order.status === 'received') return { label: 'Pagado', tone: 'paid' }
  return { label: 'Pendiente', tone: 'pending' }
}

export function orderMatchesFilter(order, filter) {
  if (filter === 'all') return true
  if (filter === 'pending') return orderStatus(order).tone === 'pending'
  if (filter === 'paid') return order.payment?.status === 'paid'
  if (filter === 'shipped') return order.status === 'in_transit' || order.status === 'shipped'
  if (filter === 'preparing') return order.status === 'preparing'
  if (filter === 'delivered') return order.status === 'delivered'
  if (filter === 'cancelled') return order.status === 'cancelled'
  return true
}

export function orderQuantity(order) {
  return (order.items ?? []).reduce((sum, item) => sum + (Number(item.quantity) || 0), 0)
}

export function dateForOrder(value, options = { dateStyle: 'medium' }) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('es-PE', options).format(new Date(value))
}

export function paymentLabel(order) {
  if (order.payment?.method === 'yape') return 'Yape'
  if (order.payment?.method === 'card') return 'Tarjeta'
  return 'Pago por confirmar'
}
