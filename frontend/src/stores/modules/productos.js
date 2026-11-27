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

    async function fetchProducts(page = 1) {
        
        // Cancela la petición anterior si sigue en curso
        controller?.abort()
        const current = new AbortController()
        controller = current
        loading.value = true
        error.value = ''

        try {
            const { data } = await api.get('/productos', {
                params: { page },
                signal: current.signal //escucha esta señal; si se cancela, corta la petición
            })

            items.value = data.data
            meta.value = data.meta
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
        resetForm
    }
})
