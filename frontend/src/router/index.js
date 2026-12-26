import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'
import CatalogView from '../views/CatalogView.vue'
import ProductDetailView from '../views/ProductDetailView.vue'
import CartView from '../views/CartView.vue'
import CheckoutView from '../views/CheckoutView.vue'
import CheckoutConfirmationView from '../views/CheckoutConfirmationView.vue'
import OrderTrackingView from '../views/OrderTrackingView.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import PasswordRecoveryView from '../views/PasswordRecoveryView.vue'
import AccountLayout from '../components/account/AccountLayout.vue'
import AccountHomeView from '../views/account/AccountHomeView.vue'
import AccountProfileView from '../views/account/AccountProfileView.vue'
import AccountAddressesView from '../views/account/AccountAddressesView.vue'
import AccountAddressEditView from '../views/account/AccountAddressEditView.vue'
import AccountFavoritesView from '../views/account/AccountFavoritesView.vue'
import AccountOrdersView from '../views/account/AccountOrdersView.vue'
import AccountOrderDetailView from '../views/account/AccountOrderDetailView.vue'
import { useAuthStore } from '../stores/auth'
import { useShoppingBag } from '../composables/useShoppingBag'

export const router = createRouter({
  history: createWebHistory(),
  scrollBehavior(to, _from, savedPosition) {
    if (to.path === _from.path && to.hash === _from.hash) return false
    if (savedPosition) return savedPosition
    return to.hash ? { el: to.hash, behavior: 'smooth' } : { top: 0 }
  },
  routes: [
    { path: '/', name: 'home', component: HomeView },
    { path: '/catalogo', name: 'catalog', component: CatalogView },
    { path: '/categorias/:slug', name: 'category', component: CatalogView },
    { path: '/productos/:slug', name: 'product', component: ProductDetailView },
    { path: '/carrito', name: 'cart', component: CartView },
    { path: '/checkout', name: 'checkout', component: CheckoutView },
    { path: '/checkout/confirmacion/:orderNumber', name: 'checkout-confirmation', component: CheckoutConfirmationView, meta: { requiresAuth: true } },
    { path: '/seguimiento/:orderNumber', name: 'tracking', component: OrderTrackingView },
    { path: '/login', name: 'login', component: LoginView, meta: { guestOnly: true } },
    { path: '/registro', name: 'register', component: RegisterView, meta: { guestOnly: true } },
    { path: '/recuperar-contrasena', name: 'password-recovery', component: PasswordRecoveryView, meta: { guestOnly: true } },
    {
      path: '/mi-cuenta',
      component: AccountLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'account-home', component: AccountHomeView },
        { path: 'perfil', name: 'account-profile', component: AccountProfileView },
        { path: 'direcciones', name: 'account-addresses', component: AccountAddressesView },
        { path: 'direcciones/nueva', name: 'account-address-new', component: AccountAddressEditView },
        { path: 'direcciones/:addressId/editar', name: 'account-address-edit', component: AccountAddressEditView },
        { path: 'favoritos', name: 'account-favorites', component: AccountFavoritesView },
        { path: 'pedidos', name: 'account-orders', component: AccountOrdersView },
        { path: 'pedidos/:orderNumber', name: 'account-order-detail', component: AccountOrderDetailView },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'home' } },
  ],
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()
  await authStore.initialize()
  try {
    await useShoppingBag().initialize(authStore.isAuthenticated)
  } catch {
    // Un fallo del carrito se muestra en la bolsa; no bloquea el catálogo ni el checkout.
  }
  try {
    await useShoppingBag().initializeFavorites(authStore.isAuthenticated)
  } catch {
    // Los errores de favoritos se conservan en el store y no bloquean la navegación.
  }

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth)
  if (requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.guestOnly && authStore.isAuthenticated) return { name: 'account-home' }
  return true
})
