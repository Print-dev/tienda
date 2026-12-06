<script setup>
import { computed } from 'vue'

const props = defineProps({
  id: { type: String, default: undefined },
  filters: { type: Object, required: true },
  categories: { type: Array, required: true },
  brands: { type: Array, required: true },
  sizes: { type: Array, required: true },
  colors: { type: Array, required: true },
  showPrice: { type: Boolean, default: true },
  open: Boolean,
})
const emit = defineEmits(['update:filters', 'close', 'clear'])

const subcategories = computed(() => {
  const scoped = props.filters.category
    ? props.categories.filter((category) => category.slug === props.filters.category)
    : props.categories
  return [...new Set(scoped.flatMap((category) => category.subcategories ?? []))]
})

function update(key, value) {
  emit('update:filters', { ...props.filters, [key]: value })
}

function toggle(key, value) {
  const selected = props.filters[key]
  update(key, selected.includes(value) ? selected.filter((item) => item !== value) : [...selected, value])
}

function setCategory(value) {
  emit('update:filters', { ...props.filters, category: value, subcategory: '' })
}
</script>

<template>
  <div v-if="open" class="catalog-filter-scrim" @click="emit('close')"></div>
  <aside :id="id" class="catalog-filter-panel" :class="{ 'is-open': open }" aria-label="Filtros de productos">
    <div class="catalog-filter-heading">
      <div><span class="eyebrow">ENCUENTRA TU CALCE</span><h2>Filtrar</h2></div>
      <button class="catalog-filter-close" type="button" aria-label="Cerrar filtros" @click="emit('close')">×</button>
    </div>

    <label class="catalog-field-label" for="filter-category">Categoría</label>
    <select id="filter-category" class="catalog-select" :value="filters.category" @change="setCategory($event.target.value)">
      <option value="">Todas las categorías</option>
      <option v-for="category in categories" :key="category.slug" :value="category.slug">{{ category.name }}</option>
    </select>

    <label class="catalog-field-label" for="filter-subcategory">Subcategoría</label>
    <select id="filter-subcategory" class="catalog-select" :value="filters.subcategory" :disabled="!subcategories.length" @change="update('subcategory', $event.target.value)">
      <option value="">Todas</option>
      <option v-for="subcategory in subcategories" :key="subcategory" :value="subcategory">{{ subcategory }}</option>
    </select>

    <section v-if="showPrice" class="catalog-filter-group" aria-labelledby="price-filter-title">
      <h3 id="price-filter-title">Precio</h3>
      <div class="catalog-price-fields">
        <label><span>Desde</span><span class="catalog-price-input"><span>S/</span><input type="number" min="0" inputmode="numeric" aria-label="Precio mínimo" :value="filters.minPrice" @input="update('minPrice', $event.target.value)"></span></label>
        <label><span>Hasta</span><span class="catalog-price-input"><span>S/</span><input type="number" min="0" inputmode="numeric" aria-label="Precio máximo" :value="filters.maxPrice" @input="update('maxPrice', $event.target.value)"></span></label>
      </div>
    </section>

    <section class="catalog-filter-group" aria-labelledby="brand-filter-title">
      <h3 id="brand-filter-title">Marca</h3>
      <label v-for="brand in brands" :key="brand" class="catalog-check"><input type="checkbox" :checked="filters.brands.includes(brand)" @change="toggle('brands', brand)"><span>{{ brand }}</span></label>
    </section>

    <section class="catalog-filter-group" aria-labelledby="size-filter-title">
      <h3 id="size-filter-title">Talla</h3>
      <div class="catalog-option-chips">
        <label v-for="size in sizes" :key="size" class="catalog-option-chip" :class="{ 'is-active': filters.sizes.includes(size) }"><input type="checkbox" :checked="filters.sizes.includes(size)" @change="toggle('sizes', size)"><span>{{ size }}</span></label>
      </div>
    </section>

    <section class="catalog-filter-group" aria-labelledby="color-filter-title">
      <h3 id="color-filter-title">Color</h3>
      <label v-for="color in colors" :key="color" class="catalog-check"><input type="checkbox" :checked="filters.colors.includes(color)" @change="toggle('colors', color)"><span>{{ color }}</span></label>
    </section>

    <div class="catalog-filter-actions">
      <button class="catalog-clear-button" type="button" @click="emit('clear')">Limpiar filtros</button>
      <button class="button button-dark catalog-apply-button" type="button" @click="emit('close')">Ver productos</button>
    </div>
  </aside>
</template>
