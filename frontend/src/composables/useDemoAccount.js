import { computed, ref } from 'vue'
import { demoCustomer, demoCustomerAddresses, demoLogin } from '../data/accountDemo'

const profileKey = 'noma-demo-account-profiles'
const addressKey = 'noma-demo-account-addresses'
const rememberedSessionKey = 'noma-demo-account-remembered'
const sessionKey = 'noma-demo-account-session'

function readJson(storage, key, fallback) {
  try {
    const value = JSON.parse(storage?.getItem(key) || 'null')
    return value ?? fallback
  } catch {
    return fallback
  }
}

function writeJson(storage, key, value) {
  try {
    storage?.setItem(key, JSON.stringify(value))
  } catch {
    // The demo remains usable in memory if browser storage is unavailable.
  }
}

const savedProfiles = readJson(globalThis.localStorage, profileKey, [])
const profiles = ref([
  { ...demoCustomer, ...(Array.isArray(savedProfiles) ? savedProfiles.find((user) => user.id === demoCustomer.id) : null) },
  ...(Array.isArray(savedProfiles) ? savedProfiles.filter((user) => user?.id && user.id !== demoCustomer.id) : []),
])
const savedAddresses = readJson(globalThis.localStorage, addressKey, {})
const addressBook = ref(savedAddresses && typeof savedAddresses === 'object' && !Array.isArray(savedAddresses) ? savedAddresses : {})
const credentials = new Map([[demoLogin.email, demoLogin.password]])

function storedSessionId() {
  try {
    return localStorage.getItem(rememberedSessionKey) || sessionStorage.getItem(sessionKey)
  } catch {
    return null
  }
}

const initialUserId = storedSessionId()
const currentUser = ref(profiles.value.find((user) => user.id === initialUserId) ?? null)
const isAuthenticated = computed(() => Boolean(currentUser.value))
const addresses = computed(() => {
  if (!currentUser.value) return []
  const saved = addressBook.value[currentUser.value.id]
  if (Array.isArray(saved)) return saved
  return currentUser.value.id === demoCustomer.id ? demoCustomerAddresses : []
})

function persistProfiles() {
  writeJson(localStorage, profileKey, profiles.value.filter((user) => user.id !== demoCustomer.id))
}

function persistAddresses() {
  writeJson(localStorage, addressKey, addressBook.value)
}

function hasAccountEmail(email) {
  const normalized = String(email ?? '').trim().toLocaleLowerCase('es')
  return profiles.value.some((user) => user.email.toLocaleLowerCase('es') === normalized)
}

function setSession(user, remember = false) {
  currentUser.value = user
  try {
    if (remember) {
      localStorage.setItem(rememberedSessionKey, user.id)
      sessionStorage.removeItem(sessionKey)
    } else {
      sessionStorage.setItem(sessionKey, user.id)
      localStorage.removeItem(rememberedSessionKey)
    }
  } catch {
    // A session can still be used until this tab is closed.
  }
}

function authenticate(email, password, remember = false) {
  const normalized = String(email ?? '').trim().toLocaleLowerCase('es')
  const user = profiles.value.find((item) => item.email.toLocaleLowerCase('es') === normalized)
  if (!user || credentials.get(normalized) !== password) return { ok: false, reason: 'Revisa el correo y la contraseña e inténtalo de nuevo.' }
  setSession(user, remember)
  return { ok: true, user }
}

function register(profile, password) {
  const email = String(profile.email ?? '').trim().toLocaleLowerCase('es')
  if (hasAccountEmail(email)) return { ok: false, reason: 'Ya existe una cuenta con este correo.' }
  const user = {
    id: `customer-${Date.now()}`,
    firstName: String(profile.firstName ?? '').trim(),
    lastName: String(profile.lastName ?? '').trim(),
    email,
    documentType: profile.documentType,
    documentNumber: String(profile.documentNumber ?? '').trim(),
    phone: String(profile.phone ?? '').trim(),
    birthDate: '',
    avatar: null,
  }
  profiles.value = [...profiles.value, user]
  credentials.set(email, password)
  persistProfiles()
  addressBook.value = { ...addressBook.value, [user.id]: [] }
  persistAddresses()
  setSession(user)
  return { ok: true, user }
}

function logout() {
  currentUser.value = null
  try {
    localStorage.removeItem(rememberedSessionKey)
    sessionStorage.removeItem(sessionKey)
  } catch {
    // The in-memory session is cleared even when storage is blocked.
  }
}

function updateProfile(patch) {
  if (!currentUser.value) return { ok: false, reason: 'Inicia sesión para editar tu perfil.' }
  const email = String(patch.email ?? currentUser.value.email).trim().toLocaleLowerCase('es')
  const collision = profiles.value.some((user) => user.id !== currentUser.value.id && user.email.toLocaleLowerCase('es') === email)
  if (collision) return { ok: false, reason: 'Ese correo ya está asociado a otra cuenta.' }
  const updated = { ...currentUser.value, ...patch, email }
  profiles.value = profiles.value.map((user) => user.id === updated.id ? updated : user)
  currentUser.value = updated
  persistProfiles()
  return { ok: true, user: updated }
}

function changePassword(currentPassword, nextPassword) {
  if (!currentUser.value) return { ok: false, reason: 'Inicia sesión para cambiar tu contraseña.' }
  const email = currentUser.value.email.toLocaleLowerCase('es')
  if (credentials.get(email) !== currentPassword) return { ok: false, reason: 'La contraseña actual no coincide.' }
  credentials.set(email, nextPassword)
  return { ok: true }
}

function saveAddress(address) {
  if (!currentUser.value) return { ok: false, reason: 'Inicia sesión para administrar tus direcciones.' }
  const existing = [...addresses.value]
  const isNew = !address.id
  const record = { ...address, id: address.id || `address-${Date.now()}` }
  let next = isNew ? [...existing, record] : existing.map((item) => item.id === record.id ? record : item)
  if (record.isDefault || next.length === 1) next = next.map((item) => ({ ...item, isDefault: item.id === record.id }))
  addressBook.value = { ...addressBook.value, [currentUser.value.id]: next }
  persistAddresses()
  return { ok: true, address: record }
}

function deleteAddress(id) {
  if (!currentUser.value) return
  const next = addresses.value.filter((address) => address.id !== id)
  if (addresses.value.find((address) => address.id === id)?.isDefault && next.length) next[0] = { ...next[0], isDefault: true }
  addressBook.value = { ...addressBook.value, [currentUser.value.id]: next }
  persistAddresses()
}

function makePrimaryAddress(id) {
  if (!currentUser.value) return
  addressBook.value = {
    ...addressBook.value,
    [currentUser.value.id]: addresses.value.map((address) => ({ ...address, isDefault: address.id === id })),
  }
  persistAddresses()
}

function requestPasswordReset(email) {
  return hasAccountEmail(email)
}

export function useDemoAccount() {
  return {
    currentUser,
    isAuthenticated,
    addresses,
    authenticate,
    register,
    logout,
    updateProfile,
    changePassword,
    saveAddress,
    deleteAddress,
    makePrimaryAddress,
    hasAccountEmail,
    requestPasswordReset,
  }
}
