<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useAppStore } from '../../stores/store'

const { formatPrice, galleryForProduct } = useAppStore()
const props = defineProps({ product: { type: Object, required: true }, favorite: Boolean })
const emit = defineEmits(['favorite'])

const selectedColor = ref('')
const fallbackSwatches = {
  negro: '#202020',
  blanco: '#e9e7e1',
  marfil: '#e9e4d9',
  rojo: '#a83a32',
  oliva: '#72745b',
  verde: '#388e3c',
  azul: '#43566d',
  celeste: '#87ceeb',
  marino: '#27394e',
  arena: '#bba98f',
  beige: '#d6c3a5',
  rosa: '#e8a0bf',
}

const productName = computed(() => props.product.name ?? props.product.nombre ?? '')
const brandName = computed(() => {
  const brand = props.product.brand ?? props.product.marca
  return typeof brand === 'string' ? brand : brand?.nombre ?? ''
})
const productPrice = computed(() => props.product.price ?? props.product.precio_vigente ?? 0)
const previousPrice = computed(() => props.product.previousPrice ?? props.product.precio_anterior ?? null)

function colorHexFor(name) {
  const normalized = String(name ?? '').toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
  return Object.entries(fallbackSwatches).find(([color]) => normalized.includes(color))?.[1] ?? '#cccccc'
}

function skuForColor(name) {
  const baseSku = props.product.sku
  const baseToken = props.product.variantColorTokens?.[props.product.color]
  const selectedToken = props.product.variantColorTokens?.[name]
  if (baseSku && baseToken && selectedToken) return baseSku.replace(baseToken, selectedToken)
  return baseSku ?? ''
}

const colorOptions = computed(() => {
  if (Array.isArray(props.product.colores)) {
    return props.product.colores.map((color) => {
      const name = color.nombre ?? color.valor ?? color.name
      return {
        name,
        hex: color.color_hex ?? color.hex ?? colorHexFor(name),
        image: color.imagen ?? color.image ?? '',
        alt: color.alt ?? '',
        sku: color.sku ?? '',
      }
    }).filter((color) => color.name)
  }

  const names = props.product.availableColors ?? [props.product.color].filter(Boolean)
  return names.map((name) => ({
    name,
    hex: colorHexFor(name),
    image: galleryForProduct(props.product, name)?.[0] ?? '',
    alt: '',
    sku: skuForColor(name),
  }))
})

watch(
  () => props.product,
  (product) => {
    const defaultColor = product.color ?? product.colores?.[0]?.nombre ?? product.availableColors?.[0] ?? ''
    selectedColor.value = colorOptions.value.some((color) => color.name === defaultColor)
      ? defaultColor
      : colorOptions.value[0]?.name ?? ''
  },
  { immediate: true },
)

const selectedColorOption = computed(() => colorOptions.value.find((color) => color.name === selectedColor.value))
const imageSrc = computed(() => selectedColorOption.value?.image || props.product.imagen || props.product.image || '')
const imageAlt = computed(() => selectedColorOption.value?.alt || props.product.alt || props.product.imageAlt || `${productName.value}${selectedColor.value ? ` en color ${selectedColor.value}` : ''}`)
const detailLocation = computed(() => ({
  name: 'product',
  params: { slug: props.product.slug },
  query: { variante: selectedColorOption.value?.sku || props.product.sku },
}))
</script>

<template>
  <article class="product-card">
    <div class="product-card-image-wrap">
      <img class="product-card-image" :src="imageSrc" :alt="imageAlt" :style="{ objectPosition: product.imagePosition }" loading="lazy" />
      <!-- <span v-if="product.badge" class="product-badge">{{ product.badge }}</span> -->
      <button class="favorite-button" :class="{ 'is-favorite': favorite }" type="button" :aria-label="favorite ? 'Quitar de favoritos' : 'Agregar a favoritos'" :aria-pressed="favorite" @click.stop="emit('favorite', product.id)">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.3 5.8a5 5 0 0 0-7.1 0L12 7l-1.2-1.2a5 5 0 0 0-7.1 7.1L12 21l8.3-8.1a5 5 0 0 0 0-7.1Z" /></svg>
      </button>
    </div>
    <div class="product-card-copy">
      <div class="product-card-heading">
        <span class="product-card-name">{{ productName }}</span>
        <span class="product-price">{{ formatPrice(productPrice) }}</span>
      </div>
      <div class="product-card-meta">
        <span>{{ brandName }}<template v-if="selectedColor"> · {{ selectedColor }}</template></span>
        <span v-if="previousPrice" class="previous-price">{{ formatPrice(previousPrice) }}</span>
      </div>
      <div v-if="colorOptions.length > 1" class="product-card-swatches" role="group" :aria-label="`Colores de ${productName}`">
        <button
          v-for="color in colorOptions"
          :key="color.name"
          class="product-card-swatch"
          :class="{ 'is-selected': selectedColor === color.name }"
          :style="{ '--swatch-color': color.hex }"
          type="button"
          :aria-label="`Elegir color ${color.name}`"
          :aria-pressed="selectedColor === color.name"
          :title="color.name"
          @click.stop="selectedColor = color.name"
        ><span class="sr-only">{{ color.name }}</span></button>
      </div>
    </div>
    <RouterLink class="product-card-overlay" :to="detailLocation" :aria-label="`Ver ${productName}`" />
  </article>
</template>
