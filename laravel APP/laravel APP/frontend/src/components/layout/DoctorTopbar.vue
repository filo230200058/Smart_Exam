<script setup>
import { Bell, ChevronDown, Menu, MoonStar, Sun } from 'lucide-vue-next'
import DoctorBreadcrumb from './DoctorBreadcrumb.vue'
import { useAuthStore } from '../../stores/auth'

defineProps({
  collapsed: Boolean,
  dark: Boolean,
})

const emit = defineEmits(['toggle-sidebar', 'toggle-dark'])
const auth = useAuthStore()
</script>

<template>
  <header class="h-16 border-b border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-5 flex items-center justify-between">
    <div class="flex items-center gap-4">
      <button class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800" @click="emit('toggle-sidebar')">
        <Menu class="w-4 h-4" />
      </button>
      <DoctorBreadcrumb />
    </div>

    <div class="flex items-center gap-3">
      <button class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800" @click="emit('toggle-dark')">
        <MoonStar v-if="!dark" class="w-4 h-4" />
        <Sun v-else class="w-4 h-4" />
      </button>
      <button class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 relative">
        <Bell class="w-4 h-4" />
        <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full" />
      </button>
      <button class="flex items-center gap-2 rounded-lg px-2 py-1 hover:bg-slate-100 dark:hover:bg-slate-800">
        <div class="w-8 h-8 rounded-full bg-blue-800 text-white text-xs flex items-center justify-center">
          {{ (auth.user?.name || 'DR').slice(0, 2).toUpperCase() }}
        </div>
        <div class="text-left hidden md:block">
          <p class="text-sm font-semibold">{{ auth.user?.name || 'Doctor' }}</p>
          <p class="text-xs text-slate-500">Instructor</p>
        </div>
        <ChevronDown class="w-4 h-4 text-slate-500" />
      </button>
    </div>
  </header>
</template>
