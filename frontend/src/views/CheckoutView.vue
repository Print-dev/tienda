<script setup>
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import BuyerForm from '../components/checkout/BuyerForm.vue'
import BillingForm from '../components/checkout/BillingForm.vue'
import ShippingAddressForm from '../components/checkout/ShippingAddressForm.vue'
import ShippingMethodSelector from '../components/checkout/ShippingMethodSelector.vue'
import PaymentMethodSelector from '../components/checkout/PaymentMethodSelector.vue'
import CouponField from '../components/checkout/CouponField.vue'
import OrderSummary from '../components/checkout/OrderSummary.vue'
import CheckoutConfirmation from '../components/checkout/CheckoutConfirmation.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useDemoOrders } from '../composables/useDemoOrders'
import { demoLocations, demoPaymentMethods, demoShippingMethods } from '../data/checkoutDemo'
import { useAppStore } from '../stores/store.js'
import { validateDemoCoupon, recordDemoCouponUsage } from '../services/demoCoupons'
import { validateCheckout } from '../utils/checkoutValidation'

const route = useRoute()
const router = useRouter()
const { formatPrice, storeIdentity } = useAppStore()
const { lines, itemCount, subtotal, favorites, clear } = useShoppingBag()
const { createDemoOrder, orderByNumber } = useDemoOrders()

const buyer = ref({ firstName: '', lastName: '', documentType: 'DNI', documentNumber: '', email: '', phone: '' })
const billing = ref({ invoiceType: 'boleta', firstName: '', lastName: '', dni: '', ruc: '', businessName: '', fiscalAddress: '' })
const address = ref({ department: '', province: '', district: '', address: '', reference: '' })
const shippingId = ref('standard')
const paymentId = ref('')
const couponCode = ref('')
const appliedCoupon = ref(null)
const couponMessage = ref('')
const couponStatus = ref('')
const errors = ref({ buyer: {}, billing: {}, address: {}, general: {} })
const isProcessing = ref(false)

const confirmedOrder = computed(() => {
  const number = typeof route.query.orden === 'string' ? route.query.orden : ''
  return number ? orderByNumber(number) : null
})
const selectedShipping = computed(() => demoShippingMethods.find((method) => method.id === shippingId.value && method.isActive) ?? null)
const selectedPayment = computed(() => demoPaymentMethods.find((method) => method.id === paymentId.value) ?? null)
const productDiscount = computed(() => lines.value.reduce((sum, line) => {
  const previous = Number(line.previousPrice)
  return previous > line.price ? sum + (previous - line.price) * line.quantity : sum
}, 0))
const originalSubtotal = computed(() => subtotal.value + productDiscount.value)
const couponDiscount = computed(() => {
  if (!appliedCoupon.value || appliedCoupon.value.type === 'free_shipping') return 0
  const coupon = appliedCoupon.value
  const value = coupon.type === 'percentage' ? subtotal.value * coupon.value / 100 : coupon.value
  return Math.min(subtotal.value, coupon.maxDiscountAmount == null ? value : Math.min(value, coupon.maxDiscountAmount))
})
const shippingBase = computed(() => selectedShipping.value?.baseCost ?? 0)
const shippingDiscount = computed(() => appliedCoupon.value?.type === 'free_shipping' ? shippingBase.value : 0)
const shippingTotal = computed(() => Math.max(0, shippingBase.value - shippingDiscount.value))
const grandTotal = computed(() => Math.max(0, originalSubtotal.value - productDiscount.value - couponDiscount.value + shippingTotal.value))

function applyCoupon() {
  const result = validateDemoCoupon(couponCode.value, subtotal.value)
  if (!result.valid) {
    appliedCoupon.value = null
    couponStatus.value = 'error'
    couponMessage.value = result.reason
    return
  }
  appliedCoupon.value = result.coupon
  couponCode.value = result.coupon.code
  couponStatus.value = 'success'
  couponMessage.value = result.coupon.type === 'free_shipping'
    ? `Cupón ${result.coupon.code} aplicado: envío gratis.`
    : `Cupón ${result.coupon.code} aplicado correctamente.`
}

function removeCoupon() {
  couponCode.value = ''
  appliedCoupon.value = null
  couponStatus.value = ''
  couponMessage.value = ''
}

function validateAppliedCoupon() {
  if (!appliedCoupon.value) return ''
  const result = validateDemoCoupon(appliedCoupon.value.code, subtotal.value)
  if (!result.valid) {
    appliedCoupon.value = null
    couponStatus.value = 'error'
    couponMessage.value = result.reason
    return result.reason
  }
  return ''
}

function onFavoriteRequest() {
  router.push({ name: 'home', hash: '#prendas-sugeridas' })
}

function buildOrderSnapshot() {
  const method = selectedShipping.value
  const fullName = `${buyer.value.firstName.trim()} ${buyer.value.lastName.trim()}`.trim()
  return {
    currency: 'PEN',
    buyer: { ...buyer.value },
    invoice_type: billing.value.invoiceType,
    billing_document: billing.value.invoiceType === 'boleta' ? billing.value.dni : billing.value.ruc,
    billing_name: billing.value.invoiceType === 'boleta'
      ? `${billing.value.firstName.trim()} ${billing.value.lastName.trim()}`.trim()
      : billing.value.businessName.trim(),
    billing_address: billing.value.invoiceType === 'factura' ? billing.value.fiscalAddress.trim() : null,
    shipping_name: fullName,
    shipping_phone: buyer.value.phone,
    shipping_department: address.value.department,
    shipping_province: address.value.province,
    shipping_district: address.value.district,
    shipping_address: address.value.address.trim(),
    shipping_reference: address.value.reference.trim() || null,
    shipping_method: {
      id: method.id,
      name: method.name,
      type: method.type,
      base_cost: method.baseCost,
      estimated_days_min: method.estimatedDaysMin,
      estimated_days_max: method.estimatedDaysMax,
    },
    payment: {
      provider: selectedPayment.value.provider,
      method: selectedPayment.value.method,
      transaction_id: null,
      amount: grandTotal.value,
      currency: 'PEN',
      status: 'demo',
    },
    items: lines.value.map((line) => ({
      product_id: line.id,
      name: line.name,
      slug: line.slug,
      image: line.image,
      image_alt: line.imageAlt,
      sku: line.sku,
      size: line.size,
      color: line.color,
      price: line.price,
      previous_price: line.previousPrice ?? null,
      quantity: line.quantity,
      subtotal: line.price * line.quantity,
    })),
    subtotal: originalSubtotal.value,
    product_discount_total: productDiscount.value,
    coupon_code: appliedCoupon.value?.code ?? null,
    coupon_discount: couponDiscount.value,
    shipping_discount: shippingDiscount.value,
    discount_total: productDiscount.value + couponDiscount.value + shippingDiscount.value,
    shipping_total: shippingTotal.value,
    tax_total: 0,
    grand_total: grandTotal.value,
  }
}

async function confirmPurchase() {
  if (isProcessing.value || confirmedOrder.value) return
  const couponError = validateAppliedCoupon()
  const result = validateCheckout({
    buyer: buyer.value,
    billing: billing.value,
    address: address.value,
    shippingMethod: selectedShipping.value,
    paymentMethod: selectedPayment.value,
    cartCount: itemCount.value,
    couponError,
  })
  errors.value = result.errors
  if (!result.valid) {
    const firstError = Object.keys(result.errors).find((section) => Object.keys(result.errors[section]).length)
    const target = firstError === 'buyer' ? 'buyer-data'
      : firstError === 'billing' ? 'billing-data'
        : firstError === 'address' ? 'shipping-address'
          : result.errors.general.shippingMethod ? 'shipping-choice'
            : result.errors.general.paymentMethod ? 'payment-choice' : 'coupon-title'
    document.getElementById(target)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
    return
  }

  isProcessing.value = true
  await new Promise((resolve) => window.setTimeout(resolve, 850))
  const order = createDemoOrder(buildOrderSnapshot())
  if (appliedCoupon.value) recordDemoCouponUsage(appliedCoupon.value, order)
  clear()
  isProcessing.value = false
  await router.replace({ name: 'checkout', query: { orden: order.order_number } })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
</script>

<template>
  <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="onFavoriteRequest" />
  <main class="checkout-page page-wrap">
    <nav class="checkout-breadcrumbs" aria-label="Migas de pan">
      <RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span>/</span><RouterLink :to="{ name: 'cart' }">Carrito</RouterLink><span>/</span><span aria-current="page">Finalizar compra</span>
    </nav>

    <CheckoutConfirmation v-if="confirmedOrder" :order="confirmedOrder" />

    <section v-else-if="!lines.length" class="checkout-empty" aria-labelledby="checkout-title">
      <span class="eyebrow">{{ storeIdentity.name }} · COMPRA SEGURA</span>
      <h1 id="checkout-title">Finalizar compra</h1>
      <div class="checkout-empty-card"><span class="checkout-empty-icon" aria-hidden="true">○</span><h2>Tu carrito está vacío</h2><p>Agrega alguna prenda antes de continuar con tu compra.</p><div><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink><RouterLink class="text-link" :to="{ name: 'cart' }">Volver al carrito</RouterLink></div></div>
    </section>

    <template v-else>
      <header class="checkout-page-heading">
        <div><span class="eyebrow">{{ storeIdentity.name }} · COMPRA SEGURA</span><h1>Finalizar compra</h1><p>Completa tus datos para preparar el pedido.</p></div>
        <span class="checkout-lock"><span aria-hidden="true">✓</span> Compra de demostración</span>
      </header>
      <p v-if="errors.general.cart" class="checkout-global-error" role="alert">{{ errors.general.cart }}</p>

      <div class="checkout-layout">
        <div class="checkout-form-column">
          <BuyerForm v-model="buyer" :errors="errors.buyer" />
          <BillingForm v-model="billing" :buyer="buyer" :errors="errors.billing" />
          <ShippingAddressForm v-model="address" :buyer="buyer" :locations="demoLocations" :errors="errors.address" />
          <ShippingMethodSelector v-model="shippingId" :methods="demoShippingMethods" :error="errors.general.shippingMethod" />
          <PaymentMethodSelector v-model="paymentId" :methods="demoPaymentMethods" :error="errors.general.paymentMethod" />
          <CouponField :code="couponCode" :status="couponStatus" :message="couponMessage" :applied="appliedCoupon" @update:code="couponCode = $event" @apply="applyCoupon" @remove="removeCoupon" />
        </div>
        <div class="checkout-summary-column">
          <OrderSummary
            :lines="lines"
            :subtotal="subtotal"
            :coupon="appliedCoupon"
            :coupon-discount="couponDiscount"
            :shipping-method="selectedShipping"
            :shipping-discount="shippingDiscount"
            :shipping-total="shippingTotal"
            :tax-total="0"
            :total="grandTotal"
            :invoice-type="billing.invoiceType"
            :payment-method="selectedPayment"
            :loading="isProcessing"
            @confirm="confirmPurchase"
          />
          <RouterLink class="checkout-back-link" :to="{ name: 'cart' }">← Volver al carrito</RouterLink>
        </div>
      </div>
    </template>
  </main>

  <Transition name="checkout-loading">
    <div v-if="isProcessing" class="checkout-processing" role="status" aria-live="polite">
      <div class="checkout-processing-card"><span class="checkout-processing-spinner" aria-hidden="true"></span><span class="eyebrow">UN MOMENTO</span><h2>Procesando tu compra...</h2><p>Estamos preparando la confirmación de demostración.</p></div>
    </div>
  </Transition>
</template>
