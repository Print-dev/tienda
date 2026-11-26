import { demoLocations } from './checkoutDemo'
import { products } from '../stores/store'
import { demoTrackingOrder } from './checkoutDemo'

export const demoLogin = {
  email: 'maria@example.com',
  password: '12',
}

export const demoCustomer = {
  id: 'demo-customer',
  firstName: 'María',
  lastName: 'Demo',
  email: demoLogin.email,
  documentType: 'DNI',
  documentNumber: '12345678',
  phone: '987654321',
  birthDate: '1994-06-15',
  avatar: null,
}

export const accountLocations = demoLocations

export const demoCustomerAddresses = [
  {
    id: 'address-home',
    label: 'Casa',
    recipient: 'María Demo',
    phone: '987654321',
    department: demoTrackingOrder.shipping_department,
    province: demoTrackingOrder.shipping_province,
    district: demoTrackingOrder.shipping_district,
    address: demoTrackingOrder.shipping_address,
    reference: demoTrackingOrder.shipping_reference,
    isDefault: true,
  },
  {
    id: 'address-work',
    label: 'Trabajo',
    recipient: 'María Demo',
    phone: '987654321',
    department: 'Lima',
    province: 'Lima',
    district: 'San Isidro',
    address: 'Av. Demo Empresarial 420, oficina 502',
    reference: 'Frente al parque central',
    isDefault: false,
  },
]

function productItem(productId, quantity, size, color) {
  const product = products.find((item) => item.id === productId)
  if (!product) return null
  const price = Number(product.price)
  return {
    product_id: product.id,
    name: product.name,
    slug: product.slug,
    image: product.image,
    image_alt: product.imageAlt,
    sku: product.sku,
    size,
    color,
    price,
    previous_price: product.previousPrice ?? null,
    quantity,
    subtotal: price * quantity,
  }
}

function sampleOrder({ orderNumber, createdAt, status, productLines, paymentStatus, paymentMethod = 'yape' }) {
  const items = productLines.map(([id, quantity, size, color]) => productItem(id, quantity, size, color)).filter(Boolean)
  const currentSubtotal = items.reduce((sum, item) => sum + item.subtotal, 0)
  const originalSubtotal = items.reduce((sum, item) => sum + Math.max(item.price, Number(item.previous_price) || 0) * item.quantity, 0)
  const productDiscount = originalSubtotal - currentSubtotal
  const shipping = 12
  return {
    ...demoTrackingOrder,
    order_number: orderNumber,
    created_at: createdAt,
    status,
    buyer: { ...demoCustomer },
    shipping_name: `${demoCustomer.firstName} ${demoCustomer.lastName}`,
    shipping_phone: demoCustomer.phone,
    items,
    subtotal: originalSubtotal,
    product_discount_total: productDiscount,
    discount_total: productDiscount,
    shipping_total: shipping,
    tax_total: 0,
    grand_total: currentSubtotal + shipping,
    shipping_method: { ...demoTrackingOrder.shipping_method, name: status === 'delivered' ? 'Envío estándar' : demoTrackingOrder.shipping_method.name },
    payment: {
      ...demoTrackingOrder.payment,
      method: paymentMethod,
      amount: currentSubtotal + shipping,
      status: paymentStatus,
    },
    shipment: status === 'delivered'
      ? { carrier: 'Transportista de demostración', tracking_number: 'DEMO-TRK-004', status, shipped_at: createdAt }
      : null,
    status_history: [
      { status: 'received', changed_at: createdAt },
      ...(status !== 'received' ? [{ status, changed_at: createdAt }] : []),
    ],
  }
}

export const demoAccountOrders = [
  demoTrackingOrder,
  sampleOrder({
    orderNumber: 'DEMO-2026-004',
    createdAt: '2026-11-02T14:20:00-05:00',
    status: 'delivered',
    productLines: [['polo-esencial', 1, 'M', 'Marfil'], ['bolso-diario', 1, 'Única', 'Negro']],
    paymentStatus: 'paid',
  }),
  sampleOrder({
    orderNumber: 'DEMO-2026-006',
    createdAt: '2026-11-17T12:15:00-05:00',
    status: 'preparing',
    productLines: [['casaca-denim', 1, 'M', 'Azul lavado']],
    paymentStatus: 'paid',
    paymentMethod: 'card',
  }),
  sampleOrder({
    orderNumber: 'DEMO-2026-007',
    createdAt: '2026-11-19T09:40:00-05:00',
    status: 'received',
    productLines: [['camisa-lino', 1, 'M', 'Arena']],
    paymentStatus: 'pending',
  }),
  sampleOrder({
    orderNumber: 'DEMO-2026-008',
    createdAt: '2026-10-21T16:10:00-05:00',
    status: 'cancelled',
    productLines: [['zapatilla-canvas', 1, '39', 'Rojo']],
    paymentStatus: 'cancelled',
  }),
]
