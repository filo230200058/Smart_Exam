<script setup>
const props = defineProps({ status: String })
const classes = {
  Draft: 'bg-amber-100 text-amber-700',
  Published: 'bg-emerald-100 text-emerald-700',
  Finished: 'bg-slate-200 text-slate-700',
}
</script>

<template>
  <span class="px-2 py-1 rounded-full text-xs font-medium" :class="classes[props.status] || classes.Draft">
    {{ status }}
  </span>
</template>
