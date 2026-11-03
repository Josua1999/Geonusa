<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import type { SharedProps } from '@/Types'

const page = usePage<SharedProps>()

const navGroups = [
  {
    title: 'Core Management',
    items: [
      { name: 'Dashboard', href: '/admin', icon: 'dashboard' },
      { name: 'WKP Management', href: '/admin/wkp', icon: 'map' },
      { name: 'Geothermal Fields', href: '/admin/fields', icon: 'layers' },
      { name: 'Wells & Drilling', href: '/admin/wells', icon: 'disc' },
      { name: 'Power Plants', href: '/admin/power-plants', icon: 'zap' },
      { name: 'Projects', href: '/admin/projects', icon: 'activity' },
    ]
  },
  {
    title: 'Data & Intelligence',
    items: [
      { name: 'Geospatial Layers', href: '/admin/geospatial', icon: 'globe' },
      { name: 'Datasets & Files', href: '/admin/datasets', icon: 'database' },
      { name: 'Research & Papers', href: '/admin/research', icon: 'book' },
      { name: 'Data Sources & Quality', href: '/admin/data-sources', icon: 'shield-check' },
    ]
  },
  {
    title: 'Administration',
    items: [
      { name: 'Users & Roles', href: '/admin/users', icon: 'users' },
      { name: 'Organizations', href: '/admin/organizations', icon: 'building' },
      { name: 'Audit Logs', href: '/admin/audit-logs', icon: 'list' },
      { name: 'System Settings', href: '/admin/settings', icon: 'settings' },
    ]
  }
]
</script>

<template>
  <div class="min-h-screen flex bg-gn-bg text-gn-text">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gn-border flex flex-col shrink-0">
      <!-- Sidebar Header -->
      <div class="h-16 px-6 border-b border-gn-border flex items-center justify-between">
        <Link href="/" class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-gn-deep-forest flex items-center justify-center text-white shadow-xs">
            <svg class="w-4 h-4 text-gn-emerald" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M12 2L2 22h20L12 2z" />
            </svg>
          </div>
          <div>
            <span class="text-sm font-bold tracking-tight text-gn-text block leading-none">GEONUSA</span>
            <span class="text-2xs text-gn-text-secondary font-mono">Control Center</span>
          </div>
        </Link>
      </div>

      <!-- Navigation Links -->
      <div class="flex-1 overflow-y-auto px-4 py-4 space-y-6 scrollbar-thin">
        <div v-for="group in navGroups" :key="group.title">
          <h5 class="px-2 mb-2 text-2xs font-semibold text-gn-text-secondary uppercase tracking-wider">
            {{ group.title }}
          </h5>
          <nav class="space-y-0.5">
            <Link
              v-for="item in group.items"
              :key="item.name"
              :href="item.href"
              class="flex items-center px-2.5 py-1.5 text-xs font-medium rounded-lg transition-colors"
              :class="page.url === item.href ? 'bg-gn-soft text-gn-deep-forest font-semibold shadow-xs' : 'text-gn-text-secondary hover:text-gn-text hover:bg-black/5'"
            >
              {{ item.name }}
            </Link>
          </nav>
        </div>
      </div>

      <!-- User footer in sidebar -->
      <div class="p-4 border-t border-gn-border bg-gn-bg/50 flex items-center justify-between">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-full bg-gn-deep-forest text-white flex items-center justify-center text-xs font-semibold shrink-0">
            {{ page.props.auth.user?.name?.charAt(0) || 'A' }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold text-gn-text truncate">{{ page.props.auth.user?.name || 'Administrator' }}</p>
            <p class="text-2xs text-gn-text-secondary uppercase truncate">{{ page.props.auth.user?.role || 'Admin' }}</p>
          </div>
        </div>

        <Link
          href="/logout"
          method="post"
          as="button"
          class="p-1.5 text-gn-text-secondary hover:text-red-600 rounded-md hover:bg-white"
          title="Sign out"
        >
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
          </svg>
        </Link>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Topbar -->
      <header class="h-16 bg-white border-b border-gn-border px-6 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-3">
          <h1 class="text-base font-semibold text-gn-text">
            <slot name="title">Dashboard</slot>
          </h1>
        </div>

        <div class="flex items-center gap-3">
          <Link
            href="/atlas"
            class="text-xs text-gn-deep-forest hover:underline font-medium inline-flex items-center gap-1.5"
            target="_blank"
          >
            <span>View Public Atlas</span>
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
          </Link>
        </div>
      </header>

      <!-- Page Content -->
      <main class="flex-1 p-6 overflow-y-auto">
        <div v-if="page.props.flash.success" class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
          {{ page.props.flash.success }}
        </div>
        <div v-if="page.props.flash.error" class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
          {{ page.props.flash.error }}
        </div>

        <slot />
      </main>
    </div>
  </div>
</template>

