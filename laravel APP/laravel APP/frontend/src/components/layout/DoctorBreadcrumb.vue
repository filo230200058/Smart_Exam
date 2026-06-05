<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const crumbs = computed(() => {
  const items = [{ label: 'Doctor', to: '/doctor' }]
  if (route.meta?.breadcrumb) items.push({ label: route.meta.breadcrumb, to: route.path })
  return items
})
</script>

<template>
  <div class="text-sm text-slate-500 dark:text-slate-400">
    <span v-for="(crumb, idx) in crumbs" :key="crumb.to">
      <RouterLink :to="crumb.to" class="hover:text-blue-700">{{ crumb.label }}</RouterLink>
      <span v-if="idx < crumbs.length - 1" class="mx-2">/</span>
    </span>
  </div>
</template>
