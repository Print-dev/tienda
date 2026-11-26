import { products } from '../stores/store'

export const demoLocations = {
  Lima: {
    Lima: ['Miraflores', 'San Isidro', 'Barranco', 'Surco', 'Cercado de Lima'],
    Callao: ['Callao', 'Bellavista', 'La Perla'],
    Huaral: ['Huaral', 'Chancay'],
  },
  Arequipa: {
    Arequipa: ['Arequipa', 'Cayma', 'Yanahuara'],
    Caylloma: ['Chivay', 'Majes'],
  },
  'La Libertad': {
    Trujillo: ['Trujillo', 'Víctor Larco Herrera', 'La Esperanza'],
    Ascope: ['Casa Grande', 'Paiján'],
  },
}

export const demoShippingMethods = [
  {
    id: 'standard',
    name: 'Envío estándar',
    type: 'standard',
    description: 'La opción práctica para recibir tu pedido.',
    baseCost: 12,
    freeOverAmount: null,
    estimatedDaysMin: 3,
    estimatedDaysMax: 5,
    isActive: true,
  },
  {
    id: 'express',
    name: 'Envío express',
    type: 'express',
    description: 'Tu pedido llega en menos tiempo.',
    baseCost: 22,
    freeOverAmount: null,
    estimatedDaysMin: 1,
    estimatedDaysMax: 2,
    isActive: true,
  },
  {
    id: 'store-pickup',
    name: 'Retiro en tienda',
    type: 'pickup',
    description: 'Disponible próximamente.',
    baseCost: 0,
    freeOverAmount: null,
    estimatedDaysMin: 1,
    estimatedDaysMax: 1,
    isActive: false,
  },
]

export const demoCoupons = [
  {
    code: 'NOMA10',
    type: 'percentage',
    value: 10,
    minPurchaseAmount: 80,
    maxDiscountAmount: 40,
    startsAt: '2026-01-01',
    endsAt: '2027-12-31',
    usageLimit: 30,
    initialUsageCount: 4,
    isActive: true,
  },
  {
    code: 'NOMA20',
    type: 'fixed',
    value: 20,
    minPurchaseAmount: 150,
    maxDiscountAmount: null,
    startsAt: '2026-01-01',
    endsAt: '2027-12-31',
    usageLimit: 20,
    initialUsageCount: 2,
    isActive: true,
  },
  {
    code: 'ENVIOFREE',
    type: 'free_shipping',
    value: 0,
    minPurchaseAmount: 0,
    maxDiscountAmount: null,
    startsAt: '2026-01-01',
    endsAt: '2027-12-31',
    usageLimit: 50,
    initialUsageCount: 8,
    isActive: true,
  },
]

export const demoPaymentMethods = [
  { id: 'yape', method: 'yape', provider: 'yape', name: 'Yape', description: 'Pago digital · demostración', icon: 'yape' },
  { id: 'card', method: 'card', provider: 'manual_demo', name: 'Tarjeta de crédito o débito', description: 'Visa · Mastercard · solo selección visual', icon: 'cards' },
]

export const orderStatusStages = [
  { id: 'received', label: 'Pedido recibido', description: 'Confirmamos los datos de tu compra.' },
  { id: 'preparing', label: 'Preparando pedido', description: 'Estamos reuniendo tus prendas.' },
  { id: 'shipped', label: 'Pedido enviado', description: 'El pedido salió de nuestro centro de despacho.' },
  { id: 'in_transit', label: 'En camino', description: 'Tu pedido está viajando hacia la dirección indicada.' },
  { id: 'delivered', label: 'Entregado', description: 'El pedido llegó a su destino.' },
]

const sampleJeans = products.find((product) => product.id === 'jean-recto')

export const demoTrackingOrder = {
  order_number: 'DEMO-2026-001',
  created_at: '2026-11-12T10:30:00-05:00',
  status: 'in_transit',
  currency: 'PEN',
  buyer: { firstName: 'María', lastName: 'Demo', email: 'maria.demo@example.test', phone: '987654321' },
  invoice_type: 'boleta',
  billing_document: '12345678',
  billing_name: 'María Demo',
  shipping_name: 'María Demo',
  shipping_phone: '987654321',
  shipping_department: 'Lima',
  shipping_province: 'Lima',
  shipping_district: 'Miraflores',
  shipping_address: 'Av. Demo 123',
  shipping_reference: 'Información de demostración',
  shipping_method: { id: 'standard', name: 'Envío estándar', type: 'standard', base_cost: 12, estimated_days_min: 3, estimated_days_max: 5 },
  payment: { provider: 'yape', method: 'yape', transaction_id: null, amount: 121, currency: 'PEN', status: 'demo' },
  items: sampleJeans ? [{
    product_id: sampleJeans.id,
    name: sampleJeans.name,
    slug: sampleJeans.slug,
    image: sampleJeans.image,
    image_alt: sampleJeans.imageAlt,
    sku: sampleJeans.sku,
    size: '30',
    color: sampleJeans.color,
    price: sampleJeans.price,
    previous_price: sampleJeans.previousPrice,
    quantity: 1,
    subtotal: sampleJeans.price,
  }] : [],
  subtotal: 129,
  discount_total: 20,
  coupon_code: null,
  shipping_total: 12,
  tax_total: 0,
  grand_total: 121,
  shipment: { carrier: 'Transportista de demostración', tracking_number: 'DEMO-TRK-001', status: 'in_transit', shipped_at: '2026-11-14T09:00:00-05:00' },
  status_history: [
    { status: 'received', changed_at: '2026-11-12T10:30:00-05:00' },
    { status: 'preparing', changed_at: '2026-11-12T14:00:00-05:00' },
    { status: 'shipped', changed_at: '2026-11-14T09:00:00-05:00' },
    { status: 'in_transit', changed_at: '2026-11-15T08:00:00-05:00' },
  ],
}
