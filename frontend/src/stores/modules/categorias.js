import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useCategoriasStore = defineStore('categorias', () => {
  const items = ref([])
  const loading = ref(false)

  const subcategoriasDeRopa = computed(() => {
    const ropa = items.value.find((category) => category.slug === 'ropa')
    if (!ropa) return []

    return ropa.children ?? items.value.filter(
      (category) => category.parent_id === ropa.id || category.parent_id === ropa.slug,
    )
  })

  async function fetchCategories() {
    if (items.value.length || loading.value) return

    loading.value = true
    try {
      const { data } = await api.get('/categorias')
      items.value = data.data ?? []
    } catch (error) {
      console.error('No se pudieron cargar las categorías:', error)
      items.value = []
    } finally {
      loading.value = false
    }
  }

  return { items, loading, subcategoriasDeRopa, fetchCategories }
})
