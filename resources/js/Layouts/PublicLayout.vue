<script setup lang="ts">
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import type { SharedProps } from '@/Types'

const page = usePage<SharedProps>()
const mobileMenuOpen = ref(false)

const navigation = [
  { name: 'Atlas', href: '/atlas' },
  { name: 'WKP Directory', href: '/wkp' },
  { name: 'Analytics', href: '/analytics' },
  { name: 'Compare', href: '/compare' },
  { name: 'Projects', href: '/projects' },
  { name: 'Data', href: '/data' },
  { name: 'Research', href: '/research' },
  { name: 'Academy', href: '/academy' },
  { name: 'Expedition', href: '/expedition' },
]
</script>

<template>
  <div class="min-h-screen flex flex-col bg-gn-bg text-gn-text selection:bg-gn-emerald/30 selection:text-gn-deep-forest">
    <!-- Top Header -->
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-gn-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
          <!-- Logo & Brand -->
          <div class="flex items-center gap-8">
            <Link href="/" class="flex items-center gap-3 group">
              <div class="w-9 h-9 rounded-lg bg-gn-deep-forest flex items-center justify-center text-white shadow-xs group-hover:bg-gn-forest transition-colors">
                <svg class="w-5 h-5 text-gn-emerald" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <path d="M12 2L2 22h20L12 2z" />
                  <circle cx="12" cy="15" r="2" fill="currentColor" />
                </svg>
              </div>
              <div class="flex flex-col">
                <span class="text-base font-bold tracking-tight text-gn-text flex items-center gap-1.5">
                  GEONUSA
                  <span class="text-2xs font-semibold px-1.5 py-0.2 bg-gn-soft text-gn-deep-forest rounded border border-gn-emerald/30">INTELLIGENCE</span>
                </span>
                <span class="text-2xs text-gn-text-secondary tracking-wider uppercase font-medium">Geothermal Energy Nusantara</span>
              </div>
            </Link>

            <!-- Desktop Nav -->
            <nav class="hidden lg:flex items-center gap-1">
              <Link
                v-for="item in navigation"
                :key="item.name"
                :href="item.href"
                class="px-3 py-1.5 text-sm font-medium rounded-md transition-colors"
                :class="page.url.startsWith(item.href) ? 'text-gn-deep-forest bg-gn-soft font-semibold' : 'text-gn-text-secondary hover:text-gn-text hover:bg-black/5'"
              >
                {{ item.name }}
              </Link>
            </nav>
          </div>

          <!-- Right Action / User -->
          <div class="hidden md:flex items-center gap-3">
            <Link
              href="/atlas"
              class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-lg bg-gn-deep-forest text-white hover:bg-gn-forest shadow-xs transition-colors"
            >
              <svg class="w-4 h-4 text-gn-emerald" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
              </svg>
              Explore Atlas
            </Link>

            <template v-if="page.props.auth.user">
              <Link
                v-if="page.props.auth.user.role === 'admin'"
                href="/admin"
                class="px-3 py-2 text-xs font-semibold text-gn-deep-forest bg-gn-soft hover:bg-[#d8e8dc] rounded-lg border border-gn-border"
              >
                Admin Panel
              </Link>
              <Link
                href="/logout"
                method="post"
                as="button"
                class="text-xs text-gn-text-secondary hover:text-gn-text font-medium"
              >
                Sign out
              </Link>
            </template>
            <template v-else>
              <Link
                href="/login"
                class="px-3 py-2 text-xs font-semibold text-gn-text-secondary hover:text-gn-text"
              >
                Sign in
              </Link>
            </template>
          </div>

          <!-- Mobile Hamburger -->
          <div class="flex lg:hidden items-center">
            <button
              @click="mobileMenuOpen = !mobileMenuOpen"
              class="p-2 text-gn-text-secondary hover:text-gn-text rounded-lg border border-gn-border"
            >
              <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Dropdown -->
      <div v-if="mobileMenuOpen" class="lg:hidden border-b border-gn-border bg-white px-4 pt-2 pb-4 space-y-1">
        <Link
          v-for="item in navigation"
          :key="item.name"
          :href="item.href"
          @click="mobileMenuOpen = false"
          class="block px-3 py-2 rounded-md text-base font-medium text-gn-text hover:bg-gn-soft"
        >
          {{ item.name }}
        </Link>
        <div class="pt-3 border-t border-gn-border">
          <Link
            href="/atlas"
            class="block w-full text-center py-2.5 px-4 font-semibold text-white bg-gn-deep-forest rounded-lg"
          >
            Explore Atlas
          </Link>
        </div>
      </div>
    </header>

    <!-- Main Content Slot -->
    <main :class="page.url.startsWith('/atlas') ? 'flex-1 min-h-0 flex flex-col' : 'flex-1'">
      <slot />
    </main>

    <!-- Footer -->
    <footer v-if="!page.url.startsWith('/atlas')" class="bg-white border-t border-gn-border mt-16 text-sm">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div class="space-y-4 md:col-span-1">
            <div class="flex items-center gap-2.5">
              <div class="w-7 h-7 rounded bg-gn-deep-forest flex items-center justify-center text-white">
                <svg class="w-4 h-4 text-gn-emerald" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <path d="M12 2L2 22h20L12 2z" />
                </svg>
              </div>
              <span class="font-bold tracking-tight text-gn-text">GEONUSA</span>
            </div>
            <p class="text-xs text-gn-text-secondary leading-relaxed">
              Geothermal Energy Nusantara Institute. Pusat data geospasial, riset, dan analisis cerdas ekosistem panas bumi Indonesia.
            </p>
            <div class="text-2xs text-gn-text-secondary font-mono">
              v1.0.0-rc1 · PostgreSQL / PostGIS Ready
            </div>
          </div>

          <div>
            <h4 class="text-xs font-semibold text-gn-text uppercase tracking-wider mb-3">Intelligence</h4>
            <ul class="space-y-2 text-xs text-gn-text-secondary">
              <li><Link href="/atlas" class="hover:text-gn-deep-forest">Geothermal Atlas</Link></li>
              <li><Link href="/wkp" class="hover:text-gn-deep-forest">WKP Directory</Link></li>
              <li><Link href="/analytics" class="hover:text-gn-deep-forest">National Analytics</Link></li>
              <li><Link href="/compare" class="hover:text-gn-deep-forest">WKP Benchmarking</Link></li>
              <li><Link href="/projects" class="hover:text-gn-deep-forest">Projects Pipeline</Link></li>
              <li><Link href="/fields" class="hover:text-gn-deep-forest">Geothermal Fields</Link></li>
              <li><Link href="/wells" class="hover:text-gn-deep-forest">Deep Wells Explorer</Link></li>
              <li><Link href="/power-plants" class="hover:text-gn-deep-forest">Power Plants (PLTP)</Link></li>
              <li><Link href="/data" class="hover:text-gn-deep-forest">Geospatial Datasets</Link></li>
              <li><Link href="/research" class="hover:text-gn-deep-forest">Scientific Repository</Link></li>
            </ul>
          </div>

          <div>
            <h4 class="text-xs font-semibold text-gn-text uppercase tracking-wider mb-3">Institute & Knowledge</h4>
            <ul class="space-y-2 text-xs text-gn-text-secondary">
              <li><Link href="/about" class="hover:text-gn-deep-forest">About GEONUSA</Link></li>
              <li><Link href="/academy" class="hover:text-gn-deep-forest">Geothermal Academy</Link></li>
              <li><Link href="/expedition" class="hover:text-gn-deep-forest">Nusantara Expedition</Link></li>
              <li><Link href="/organizations" class="hover:text-gn-deep-forest">Ecosystem Directory</Link></li>
              <li><Link href="/researchers" class="hover:text-gn-deep-forest">Researcher Profiles</Link></li>
              <li><Link href="/news" class="hover:text-gn-deep-forest">News & Updates</Link></li>
              <li><Link href="/contact" class="hover:text-gn-deep-forest">Contact & Collaboration</Link></li>
            </ul>
          </div>

          <div>
            <h4 class="text-xs font-semibold text-gn-text uppercase tracking-wider mb-3">Data Governance</h4>
            <ul class="space-y-2 text-xs text-gn-text-secondary">
              <li><span class="text-gn-text font-medium">Provenance Principle:</span> Semua data memiliki rujukan sumber resmi & status verifikasi.</li>
              <li><span class="text-gn-text font-medium">Quality Tier:</span> Official · Verified · Reviewed.</li>
              <li><Link href="/developers" class="text-gn-deep-forest font-semibold hover:underline">Developer API Ecosystem →</Link></li>
              <li class="pt-2 text-2xs text-gn-text-secondary/80">© {{ new Date().getFullYear() }} GEONUSA Institute. Hak Cipta Dilindungi.</li>
            </ul>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

