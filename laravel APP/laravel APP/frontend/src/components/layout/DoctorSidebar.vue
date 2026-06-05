<script setup>
import { ClipboardList, ChartColumnBig, FileText, GraduationCap, LayoutDashboard, Users } from 'lucide-vue-next'

defineProps({
  collapsed: Boolean,
})

const navItems = [
  { label: 'Dashboard', to: '/doctor', icon: LayoutDashboard },
  { label: 'Exams', to: '/doctor/exams', icon: ClipboardList },
  { label: 'Submissions', to: '/doctor/submissions', icon: FileText },
  { label: 'Students', to: '/doctor/students', icon: Users },
  { label: 'Results & Analytics', to: '/doctor/results', icon: ChartColumnBig },
]
</script>

<template>
  <aside class="h-screen sticky top-0 border-r border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 transition-all" :class="collapsed ? 'w-20' : 'w-72'">
    <div class="h-16 px-4 flex items-center gap-3 border-b border-slate-200 dark:border-slate-700">
      <GraduationCap class="text-blue-900 dark:text-blue-300" />
      <div v-if="!collapsed">
        <p class="text-sm font-semibold text-slate-900 dark:text-slate-200">University Panel</p>
        <p class="text-xs text-slate-500">Doctor Dashboard</p>
      </div>
    </div>
    <nav class="p-3 space-y-1">
      <RouterLink
        v-for="item in navItems"
        :key="item.to"
        :to="item.to"
        class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
        active-class="!bg-blue-50 !text-blue-900 dark:!bg-blue-900/30 dark:!text-blue-300"
      >
        <component :is="item.icon" class="w-4 h-4" />
        <span v-if="!collapsed">{{ item.label }}</span>
      </RouterLink>
    </nav>
  </aside>
</template>
