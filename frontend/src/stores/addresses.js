import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'
import { useAuthStore } from './auth'

function mapAddress(address) {
  return {
    id: String(address.id),
    label: address.label ?? '',
    recipient: address.nombre_destinatario,
    phone: address.telefono,
    department: address.departamento,
    province: address.provincia,
    district: address.distrito,
    address: address.direccion,
    reference: address.referencia ?? '',
    isDefault: Boolean(address.is_default),
  }
}

function addressPayload(address) {
  return {
    label: address.label || null,
    nombre_destinatario: address.recipient,
    telefono: address.phone,
    departamento: address.department,
    provincia: address.province,
    distrito: address.district,
    direccion: address.address,
    referencia: address.reference || null,
    is_default: Boolean(address.isDefault),
  }
}

export const useAddressesStore = defineStore('addresses', () => {
  const addresses = ref([])
  const loading = ref(false)
  const saving = ref(false)
  const error = ref('')
  let loaded = false
  let loadingRequest = null
  let generation = 0

  function replaceAddresses(data) {
    addresses.value = (data ?? []).map(mapAddress)
    loaded = true
  }

  function handleError(err) {
    if (err.response?.status === 401) {
      const authStore = useAuthStore()
      authStore.user = null
      authStore.initialized = true
      clear()
    }
    error.value = err.response?.status === 401
      ? 'Tu sesión terminó. Inicia sesión para administrar tus direcciones.'
      : 'No se pudieron guardar tus cambios. Inténtalo de nuevo.'
  }

  async function fetchAddresses(force = false) {
    if (loaded && !force) return addresses.value
    if (loadingRequest) return loadingRequest

    loading.value = true
    error.value = ''
    const requestGeneration = generation
    loadingRequest = (async () => {
      try {
        const { data } = await api.get('/direcciones')
        if (requestGeneration !== generation) return addresses.value
        replaceAddresses(data.data)
        return addresses.value
      } catch (err) {
        handleError(err)
        throw err
      } finally {
        if (requestGeneration === generation) {
          loading.value = false
          loadingRequest = null
        }
      }
    })()

    return loadingRequest
  }

  async function createAddress(address) {
    saving.value = true
    error.value = ''
    const requestGeneration = generation
    try {
      const { data } = await api.post('/direcciones', addressPayload(address))
      if (requestGeneration === generation) replaceAddresses(data.data)
      return addresses.value
    } catch (err) {
      if (requestGeneration === generation) handleError(err)
      throw err
    } finally {
      if (requestGeneration === generation) saving.value = false
    }
  }

  async function updateAddress(address) {
    saving.value = true
    error.value = ''
    const requestGeneration = generation
    try {
      const { data } = await api.put(`/direcciones/${encodeURIComponent(address.id)}`, addressPayload(address))
      if (requestGeneration === generation) replaceAddresses(data.data)
      return addresses.value
    } catch (err) {
      if (requestGeneration === generation) handleError(err)
      throw err
    } finally {
      if (requestGeneration === generation) saving.value = false
    }
  }

  async function deleteAddress(id) {
    saving.value = true
    error.value = ''
    const requestGeneration = generation
    try {
      const { data } = await api.delete(`/direcciones/${encodeURIComponent(id)}`)
      if (requestGeneration === generation) replaceAddresses(data.data)
      return addresses.value
    } catch (err) {
      if (requestGeneration === generation) handleError(err)
      throw err
    } finally {
      if (requestGeneration === generation) saving.value = false
    }
  }

  async function makeDefault(id) {
    saving.value = true
    error.value = ''
    const requestGeneration = generation
    try {
      const { data } = await api.patch(`/direcciones/${encodeURIComponent(id)}/predeterminada`)
      if (requestGeneration === generation) replaceAddresses(data.data)
      return addresses.value
    } catch (err) {
      if (requestGeneration === generation) handleError(err)
      throw err
    } finally {
      if (requestGeneration === generation) saving.value = false
    }
  }

  function clear() {
    generation += 1
    addresses.value = []
    loaded = false
    error.value = ''
    loading.value = false
    saving.value = false
    loadingRequest = null
  }

  return {
    addresses,
    loading,
    saving,
    error,
    fetchAddresses,
    createAddress,
    updateAddress,
    deleteAddress,
    makeDefault,
    clear,
  }
})
