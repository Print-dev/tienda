<script setup>
import { RouterLink } from 'vue-router'

defineProps({
  eyebrow: { type: String, default: 'MI CUENTA' },
  title: { type: String, required: true },
  description: { type: String, default: '' },
  breadcrumbs: { type: Array, default: () => [] },
})
</script>

<template>
  <div class="account-page-heading">
    <nav v-if="breadcrumbs.length" class="account-breadcrumbs" aria-label="Migas de pan">
      <template v-for="(crumb, index) in breadcrumbs" :key="crumb.label">
        <RouterLink v-if="crumb.to" :to="crumb.to">{{ crumb.label }}</RouterLink><span v-else aria-current="page">{{ crumb.label }}</span>
        <span v-if="index < breadcrumbs.length - 1" aria-hidden="true">/</span>
      </template>
    </nav>
    <span class="eyebrow">{{ eyebrow }}</span>
    <h1>{{ title }}</h1>
    <p v-if="description">{{ description }}</p>
  </div>
</template>
