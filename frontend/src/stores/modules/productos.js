import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useProductosStore = defineStore('productos', () => {
    // ───────── Listado ─────────
    const items = ref([])
    const loading = ref(false)
    const error = ref('')
    const meta = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        from: null,
        to: null
    })

    let controller = null

    const hasProducts = computed(() => items.value.length > 0)
    const isInitialLoading = computed(() => loading.value && !hasProducts.value)


    
    async function fetchProducts(page = 1, filters = {}) {
        controller?.abort()
        const current = new AbortController()
        controller = current
        loading.value = true
        error.value = ''
        if (page === 1) {
            items.value = []
            meta.value = { current_page: 1, last_page: 1, total: 0, from: null, to: null }
        }

        try {
            const { data } = await api.get('/productos', {
                params: { ...filters, page },
                signal: current.signal
            })

            const nextItems = data.data ?? []
            items.value = page > 1
                ? [...items.value, ...nextItems.filter((next) => !items.value.some((item) => item.id === next.id))]
                : nextItems
            meta.value = data.meta ?? meta.value
        } catch (err) {
            // Una petición cancelada no es un error real
            if (err.code === 'ERR_CANCELED') return

            console.error(err)
            error.value = err.response?.status === 422
                ? 'Algunos filtros no son válidos. Revísalos e inténtalo de nuevo.'
                : 'No se pudieron cargar los productos.'
        } finally {
            // Solo apagar loading si esta es la petición vigente
            if (controller === current) {
                loading.value = false
                controller = null
            }
        }
    }

    // ───────── Detalle por slug (página pública /productos/:slug) ─────────
    // Estado PROPIO: no se mezcla con items/loading/error del listado, porque si no,
    // abrir un producto borraría la lista (o al revés) y compartirían el mismo "cancelar".
    const detalle = ref(null)                 // el producto que se está mostrando
    const detalleLoading = ref(false)
    const detalleError = ref('')              // error general (red, servidor)
    const detalleNoEncontrado = ref(false)    // 404: el slug no existe o no está activo

    let detalleController = null

    const relacionados = ref([])
    const relacionadosLoading = ref(false)
    const relacionadosError = ref('')
    let relacionadosController = null

    async function fetchProductosRelacionados(slug) {
        relacionadosController?.abort()
        const current = new AbortController()
        relacionadosController = current
        relacionados.value = []
        relacionadosLoading.value = true
        relacionadosError.value = ''

        try {
            const { data } = await api.get(`/productos/${encodeURIComponent(slug)}/related`, {
                signal: current.signal
            })
            relacionados.value = data.data ?? []
        } catch (err) {
            if (err.code === 'ERR_CANCELED') return
            console.error(err)
            relacionadosError.value = 'No se pudieron cargar los productos relacionados.'
        } finally {
            if (relacionadosController === current) {
                relacionadosLoading.value = false
                relacionadosController = null
            }
        }
    }

    function cancelRelacionados() {
        relacionadosController?.abort()
        relacionadosController = null
        relacionadosLoading.value = false
    }

    async function fetchProductoPorSlug(slug) {
        // Si el usuario cambia de producto antes de que llegue la respuesta anterior, se cancela
        detalleController?.abort()
        const current = new AbortController()
        detalleController = current

        detalle.value = null                  // evita mostrar un instante el producto ANTERIOR
        detalleLoading.value = true
        detalleError.value = ''
        detalleNoEncontrado.value = false

        try {
            // encodeURIComponent protege el slug si trae caracteres raros
            const { data } = await api.get(`/productos/${encodeURIComponent(slug)}`, {
                signal: current.signal
            })

            detalle.value = data.data
        } catch (err) {
            // Cancelada por una petición más nueva: no es un error
            if (err.code === 'ERR_CANCELED') return

            if (err.response?.status === 404) {
                detalleNoEncontrado.value = true
            } else {
                console.error(err)
                detalleError.value = 'No se pudo cargar el producto.'
            }
        } finally {
            // Solo apagar loading si esta sigue siendo la petición vigente
            if (detalleController === current) {
                detalleLoading.value = false
                detalleController = null
            }
        }
    }

    function cancelDetalle() {
        detalleController?.abort()
        detalleController = null
        detalleLoading.value = false
    }

    async function fetchProductsRecomendados(){
        controller?.abort()
        const current = new AbortController()
        controller = current
        loading.value = true
        error.value = ''
        try {
            const { data } = await api.get('/productos/recomendados')

            items.value = data.data
            //meta.value = data.meta
        } catch (err) {
            // Una petición cancelada no es un error real
            if (err.code === 'ERR_CANCELED') return

            console.error(err)
            error.value = 'No se pudieron cargar los productos.'
        } finally {
            // Solo apagar loading si esta es la petición vigente
            if (controller === current) {
                loading.value = false
                controller = null
            }
        }    
         
    }

    function cancel() {
        controller?.abort()
        controller = null
        loading.value = false
    }

    // ───────── Formulario (crear / editar) ─────────
    const product = ref(null)              // producto que se está editando
    const loadingProduct = ref(false)
    const saving = ref(false)
    const validationErrors = ref({})       // errores 422 de Laravel, por campo
    const formError = ref('')              // error general del formulario

    async function fetchProduct(id) {
        loadingProduct.value = true
        formError.value = ''

        try {
            const { data } = await api.get(`/productos/${id}`)
            product.value = data.data
        } catch (err) {
            console.error(err)
            formError.value = 'No se pudo cargar el producto.'
        } finally {
            loadingProduct.value = false
        }
    }

    // Devuelve el producto guardado, o null si falló
    async function saveProduct(payload, id = null) {
        saving.value = true
        validationErrors.value = {}
        formError.value = ''

        try {
            const { data } = id
                ? await api.put(`/products/${id}`, payload)
                : await api.post('/products', payload)

            return data.data
        } catch (err) {
            if (err.response?.status === 422) {
                validationErrors.value = err.response.data.errors
            } else {
                console.error(err)
                formError.value = 'No se pudo guardar el producto.'
            }
            return null
        } finally {
            saving.value = false
        }
    }

    function resetForm() {
        product.value = null
        validationErrors.value = {}
        formError.value = ''
    }
    

    return {
        // listado
        items,
        meta,
        loading,
        error,
        hasProducts,
        isInitialLoading,
        fetchProducts,
        fetchProductsRecomendados,
        cancel,
        // formulario
        product,
        loadingProduct,
        saving,
        validationErrors,
        formError,
        fetchProduct,
        saveProduct,
        resetForm,
        // OBTENER POR SLUG
        detalle,
        detalleLoading,
        detalleError,
        detalleNoEncontrado,
        fetchProductoPorSlug,
        cancelDetalle,
        relacionados,
        relacionadosLoading,
        relacionadosError,
        fetchProductosRelacionados,
        cancelRelacionados,
    }
})
