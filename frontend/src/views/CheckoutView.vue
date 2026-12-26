<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/common/AppHeader.vue'
import BillingForm from '../components/checkout/BillingForm.vue'
import ShippingAddressForm from '../components/checkout/ShippingAddressForm.vue'
import ShippingMethodSelector from '../components/checkout/ShippingMethodSelector.vue'
import OrderSummary from '../components/checkout/OrderSummary.vue'
import { useShoppingBag } from '../composables/useShoppingBag'
import { useAuthStore } from '../stores/auth'
import { useAppStore } from '../stores/store.js'
import { createOrder, getCheckoutSummary } from '../services/orders'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { storeIdentity } = useAppStore()
const bag = useShoppingBag()
const { lines, itemCount, favorites, loading: bagLoading, syncing, error: bagError } = bag
const addresses = ref([])
const methods = ref([])
const checkoutLines = ref([])
const amounts = ref({ subtotal: null, envio: null, total: null })
const selectedAddressId = ref('')
const selectedMethodId = ref('')
const checkoutLoading = ref(false)
const submitting = ref(false)
const message = ref('')
const createdOrderNumber = ref('')
const formErrors = ref({ buyer: {}, billing: {}, address: '', shippingMethod: '' })
let quoteRequest = 0

function splitName(name = '') {
  const words = name.trim().split(/\s+/).filter(Boolean)
  return { firstName: words.slice(0, -1).join(' '), lastName: words.at(-1) ?? '' }
}

const buyer = ref({ ...splitName(authStore.user?.name), documentType: 'DNI', documentNumber: authStore.user?.numdocumento ?? '', email: authStore.user?.email ?? '', phone: authStore.user?.numerocel ?? '' })
const billing = ref({ invoiceType: 'boleta', firstName: buyer.value.firstName, lastName: buyer.value.lastName, dni: authStore.user?.tipodocumento === 'DNI' ? authStore.user?.numdocumento ?? '' : '', ruc: '', businessName: '', fiscalAddress: '' })
const totalCount = computed(() => checkoutLines.value.reduce((sum, line) => sum + line.quantity, 0))
const selectedMethod = computed(() => methods.value.find((item) => String(item.id) === selectedMethodId.value))

watch(() => authStore.user, (user) => {
  if (!user) return
  const name = splitName(user.name)
  buyer.value = { ...buyer.value, ...name, email: user.email ?? buyer.value.email, phone: user.numerocel ?? buyer.value.phone, documentNumber: user.numdocumento ?? buyer.value.documentNumber }
  if (billing.value.invoiceType === 'boleta') billing.value = { ...billing.value, firstName: name.firstName, lastName: name.lastName, dni: user.tipodocumento === 'DNI' ? user.numdocumento ?? '' : billing.value.dni }
}, { immediate: true })

function mapCheckoutLine(item) {
  return {
    variantId: item.variante_id,
    sku: item.variante?.sku ?? '',
    quantity: Number(item.cantidad) || 0,
    name: item.producto?.nombre ?? 'Producto',
    image: item.producto?.imagen ?? '',
    imageAlt: item.producto?.alt ?? item.producto?.nombre ?? '',
    label: item.variante?.etiqueta ?? 'Variante',
    price: Number(item.precio_vigente) || 0,
    lineSubtotal: Number(item.subtotal) || 0,
  }
}

async function loadCheckout() {
  if (!authStore.isAuthenticated) {
    checkoutLines.value = lines.value
    amounts.value = { subtotal: bag.summary.value.subtotal, envio: null, total: null }
    return
  }
  checkoutLoading.value = true
  message.value = ''
  try {
    const { data } = await getCheckoutSummary()
    const checkout = data.data
    addresses.value = checkout.direcciones
    methods.value = checkout.metodos_envio
    checkoutLines.value = checkout.carrito.items.map(mapCheckoutLine)
    amounts.value = checkout.importes
    const defaultAddress = addresses.value.find((address) => address.is_default) ?? addresses.value[0]
    if (!selectedAddressId.value && defaultAddress) selectedAddressId.value = String(defaultAddress.id)
    if (!selectedMethodId.value && methods.value.length) selectedMethodId.value = String(methods.value[0].id)
    if (selectedMethodId.value) await refreshQuote()
  } catch (error) {
    message.value = error.response?.data?.message ?? 'No se pudo cargar el resumen del checkout.'
  } finally {
    checkoutLoading.value = false
  }
}

async function refreshQuote() {
  if (!authStore.isAuthenticated || !selectedMethodId.value) return
  const method = methods.value.find((item) => String(item.id) === selectedMethodId.value)
  if (method?.tipo === 'delivery' && !selectedAddressId.value) {
    amounts.value = { ...amounts.value, envio: null, total: null }
    return
  }
  const requestId = ++quoteRequest
  checkoutLoading.value = true
  try {
    const params = { metodo_envio_id: selectedMethodId.value }
    if (selectedAddressId.value) params.direccion_id = selectedAddressId.value
    const { data } = await getCheckoutSummary(params)
    if (requestId !== quoteRequest) return
    amounts.value = data.data.importes
  } catch (error) {
    if (requestId === quoteRequest) message.value = error.response?.data?.message ?? 'No se pudo actualizar el costo de entrega.'
  } finally {
    if (requestId === quoteRequest) checkoutLoading.value = false
  }
}

watch([selectedAddressId, selectedMethodId], refreshQuote)
onMounted(async () => {
  if (authStore.isAuthenticated) {
    try { await bag.initialize(true) } catch { message.value = bagError.value || 'No se pudo sincronizar tu bolsa.'; return }
  }
  await loadCheckout()
})

function validate() {
  formErrors.value = { buyer: {}, billing: {}, address: '', shippingMethod: '' }
  const required = (value) => String(value ?? '').trim().length > 0
  if (billing.value.invoiceType === 'boleta') {
    if (!required(billing.value.firstName)) formErrors.value.billing.firstName = 'Ingresa los nombres para la boleta.'
    if (!required(billing.value.lastName)) formErrors.value.billing.lastName = 'Ingresa los apellidos para la boleta.'
    if (!/^\d{8}$/.test(billing.value.dni)) formErrors.value.billing.dni = 'El DNI debe tener 8 dígitos.'
  } else {
    if (!/^\d{11}$/.test(billing.value.ruc)) formErrors.value.billing.ruc = 'El RUC debe tener 11 dígitos.'
    if (!required(billing.value.businessName)) formErrors.value.billing.businessName = 'Ingresa la razón social.'
    if (!required(billing.value.fiscalAddress)) formErrors.value.billing.fiscalAddress = 'Ingresa la dirección fiscal.'
  }
  if (!selectedMethodId.value) formErrors.value.shippingMethod = 'Selecciona un método de entrega.'
  const method = methods.value.find((item) => String(item.id) === selectedMethodId.value)
  if (method?.tipo === 'delivery' && !selectedAddressId.value) formErrors.value.address = 'Selecciona una dirección de entrega.'
  return !Object.values(formErrors.value).some((value) => typeof value === 'string' ? !!value : Object.keys(value).length > 0)
}

async function confirmPurchase() {
  message.value = ''
  if (!authStore.isAuthenticated) {
    await router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }
  if (submitting.value || !validate()) return
  submitting.value = true
  try {
    const method = methods.value.find((item) => String(item.id) === selectedMethodId.value)
    const billingData = billing.value.invoiceType === 'boleta'
      ? { tipo: 'boleta', documento: billing.value.dni, nombre: `${billing.value.firstName} ${billing.value.lastName}`.trim() }
      : { tipo: 'factura', documento: billing.value.ruc, nombre: billing.value.businessName.trim(), direccion: billing.value.fiscalAddress.trim() }
    const { data } = await createOrder({
      direccion_id: method?.tipo === 'delivery' ? Number(selectedAddressId.value) : null,
      metodo_envio_id: Number(selectedMethodId.value),
      facturacion: billingData,
    })
    bag.clearAuthenticatedCart()
    createdOrderNumber.value = data.data.numero_orden
    try {
      await router.push({ name: 'checkout-confirmation', params: { orderNumber: createdOrderNumber.value } })
    } catch {
      message.value = 'El pedido se creó. Puedes abrir su confirmación desde este enlace.'
    }
  } catch (error) {
    if (error.response?.status === 422) {
      const errors = error.response.data.errors ?? {}
      message.value = Object.values(errors).flat().join(' ')
    } else {
      message.value = error.response?.data?.message ?? 'No se pudo crear el pedido. Tu carrito sigue disponible.'
    }
  } finally {
    submitting.value = false
  }
}

function onFavoriteRequest() { router.push({ name: 'home', hash: '#prendas-sugeridas' }) }
</script>

<template>
  <AppHeader :cart-count="itemCount" :favorite-count="favorites.length" @show-favorites="onFavoriteRequest" />
  <main class="checkout-page page-wrap">
    <nav class="checkout-breadcrumbs" aria-label="Migas de pan"><RouterLink :to="{ name: 'home' }">Inicio</RouterLink><span>/</span><RouterLink :to="{ name: 'cart' }">Carrito</RouterLink><span>/</span><span aria-current="page">Finalizar compra</span></nav>
    <section v-if="!checkoutLines.length && !bagLoading && !checkoutLoading && !bagError" class="checkout-empty" aria-labelledby="checkout-title">
      <span class="eyebrow">{{ storeIdentity.name }} · TU COMPRA</span><h1 id="checkout-title">Finalizar compra</h1>
      <div class="checkout-empty-card"><h2>Tu bolsa está vacía</h2><p>Agrega productos antes de confirmar tu pedido.</p><div><RouterLink class="button button-dark" :to="{ name: 'catalog' }">Explorar productos</RouterLink><RouterLink class="text-link" :to="{ name: 'cart' }">Volver a la bolsa</RouterLink></div></div>
    </section>
    <template v-else>
      <header class="checkout-page-heading"><div><span class="eyebrow">{{ storeIdentity.name }} · TU COMPRA</span><h1>Finalizar compra</h1><p>Revisa tus datos, entrega e importes antes de confirmar.</p></div><span class="checkout-lock">{{ authStore.isAuthenticated ? 'Sesión iniciada' : 'Puedes revisar como invitado' }}</span></header>
      <p v-if="bagLoading || syncing || checkoutLoading" class="checkout-global-error" role="status">{{ syncing ? 'Sincronizando los productos con tu cuenta…' : 'Actualizando el resumen…' }}</p>
      <p v-if="message || bagError" class="checkout-global-error" role="alert">{{ message || bagError }}</p>
      <RouterLink v-if="createdOrderNumber" class="account-text-action" :to="{ name: 'checkout-confirmation', params: { orderNumber: createdOrderNumber } }">Abrir pedido {{ createdOrderNumber }}</RouterLink>
      <div class="checkout-layout">
        <div class="checkout-form-column">
          <section class="checkout-section" aria-labelledby="buyer-title">
            <div class="checkout-section-heading"><span class="checkout-step">01</span><div><h2 id="buyer-title">Datos de la cuenta</h2><p>El pedido quedará asociado a tu cuenta.</p></div></div>
            <div v-if="authStore.user" class="checkout-fields">
              <div class="checkout-field"><span>Comprador</span><strong>{{ authStore.user.name }}</strong></div>
              <div class="checkout-field"><span>Correo</span><strong>{{ authStore.user.email }}</strong></div>
              <div class="checkout-field"><span>Celular</span><strong>{{ authStore.user.numerocel || 'No registrado' }}</strong></div>
            </div>
            <p v-else>Inicia sesión para usar los datos de tu cuenta y continuar.</p>
          </section>
          <BillingForm v-model="billing" :buyer="buyer" :errors="formErrors.billing" />
          <ShippingAddressForm v-if="authStore.isAuthenticated && selectedMethod?.tipo !== 'pickup'" v-model="selectedAddressId" :addresses="addresses" :error="formErrors.address" :loading="checkoutLoading" />
          <ShippingMethodSelector v-if="authStore.isAuthenticated" v-model="selectedMethodId" :methods="methods" :selected-cost="amounts.envio" :error="formErrors.shippingMethod" :loading="checkoutLoading" />
          <p v-else class="checkout-global-error">Inicia sesión para cargar tus direcciones y opciones de entrega. Tu bolsa se conservará.</p>
        </div>
        <div class="checkout-summary-column">
          <OrderSummary :lines="checkoutLines" :item-count="totalCount" :subtotal="amounts.subtotal ?? 0" :shipping="amounts.envio" :total="amounts.total" :loading="bagLoading || syncing || checkoutLoading" :submitting="submitting" :is-authenticated="authStore.isAuthenticated" @confirm="confirmPurchase" />
          <RouterLink class="checkout-back-link" :to="{ name: 'cart' }">← Volver a la bolsa</RouterLink>
        </div>
      </div>
    </template>
  </main>
</template>
