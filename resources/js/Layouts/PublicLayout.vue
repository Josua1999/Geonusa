<script setup lang="ts">
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import type { SharedProps } from '@/Types'

const page = usePage<SharedProps>()
const mobileMenuOpen = ref(false)

const navigation = [
  { name: 'Geothermal Atlas', href: '/atlas' },
  { name: 'WKP Directory', href: '/wkp' },
]
</script>

<template>
  <div class="min-h-screen flex flex-col bg-geonusa-bg text-geonusa-text selection:bg-geonusa-accent/20 selection:text-geonusa-primary">
    <!-- Top Header -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-geonusa-border">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
          <!-- Logo & Brand -->
          <div class="flex items-center gap-8">
            <Link href="/" class="flex items-center gap-2.5 group">
              <img
                src="/logo geonusa.png"
                alt="GEONUSA — Geothermal Energy Nusantara Institute"
                class="h-9 w-auto object-contain transition-opacity group-hover:opacity-90"
              />
              <span class="hidden xl:inline-flex text-2xs font-bold px-2 py-0.5 bg-geonusa-teal/10 text-geonusa-teal rounded border border-geonusa-teal/20 tracking-wider">
                INTELLIGENCE
              </span>
            </Link>

            <!-- Desktop Nav -->
            <nav class="hidden lg:flex items-center gap-1">
              <Link
                v-for="item in navigation"
                :key="item.name"
                :href="item.href"
                class="px-3.5 py-1.5 text-sm font-semibold rounded-md transition-colors"
                :class="page.url.startsWith(item.href) ? 'text-geonusa-primary bg-geonusa-accent/15' : 'text-geonusa-muted hover:text-geonusa-primary hover:bg-black/5'"
              >
                {{ item.name }}
              </Link>
            </nav>
          </div>

          <!-- Right Action / User -->
          <div class="hidden md:flex items-center gap-3">
            <Link
              href="/atlas"
              class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold rounded-lg bg-geonusa-accent text-white hover:bg-[#73a528] active:bg-[#628f20] shadow-xs transition-colors"
            >
              <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
              </svg>
              Explore Atlas
            </Link>

            <template v-if="page.props.auth.user">
              <Link
                v-if="page.props.auth.user.role === 'admin'"
                href="/admin"
                class="px-3 py-2 text-xs font-bold text-geonusa-teal bg-geonusa-teal/10 hover:bg-geonusa-teal/20 rounded-lg border border-geonusa-teal/20"
              >
                Admin Panel
              </Link>
              <Link
                href="/logout"
                method="post"
                as="button"
                class="text-xs text-geonusa-muted hover:text-geonusa-primary font-medium"
              >
                Sign out
              </Link>
            </template>
            <template v-else>
              <Link
                href="/login"
                class="px-3 py-2 text-xs font-semibold text-geonusa-muted hover:text-geonusa-primary"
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
      <div v-if="mobileMenuOpen" class="lg:hidden border-b border-geonusa-border bg-white px-4 pt-2 pb-4 space-y-1">
        <Link
          v-for="item in navigation"
          :key="item.name"
          :href="item.href"
          @click="mobileMenuOpen = false"
          class="block px-3 py-2 rounded-md text-base font-semibold text-geonusa-text hover:bg-geonusa-bg"
        >
          {{ item.name }}
        </Link>
        <div class="pt-3 border-t border-geonusa-border">
          <Link
            href="/atlas"
            class="block w-full text-center py-2.5 px-4 font-bold text-white bg-geonusa-accent hover:bg-[#73a528] rounded-lg"
          >
            Explore Atlas
          </Link>
        </div>
      </div>
    </header>

    <!-- Main Content Slot -->
    <main :class="page.url.startsWith('/atlas') ? 'flex-1 min-h-0 flex flex-col bg-geonusa-bg' : 'flex-1 bg-geonusa-bg'">
      <slot />
    </main>

    <!-- Footer -->
    <footer v-if="!page.url.startsWith('/atlas')" class="bg-geonusa-primary border-t border-geonusa-teal/40 mt-16 text-sm text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div class="space-y-4 md:col-span-1">
            <Link href="/" class="block">
              <img
                src="/logo geonusa.png"
                alt="GEONUSA — Geothermal Energy Nusantara Institute"
                class="h-8 w-auto object-contain brightness-0 invert"
              />
            </Link>
            <p class="text-xs text-slate-300 leading-relaxed">
              Geothermal Energy Nusantara Institute. Pusat data geospasial, riset, dan analisis cerdas ekosistem panas bumi Indonesia.
            </p>
            <div class="text-2xs text-slate-400 font-mono">
              v1.0.0-rc1 · PostgreSQL / PostGIS Ready
            </div>
          </div>

          <div>
            <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-3">Sistem Geospasial</h4>
            <ul class="space-y-2 text-xs text-slate-300">
              <li><Link href="/atlas" class="hover:text-geonusa-accent transition-colors font-medium">Geothermal Atlas Indonesia</Link></li>
              <li><Link href="/wkp" class="hover:text-geonusa-accent transition-colors font-medium">Direktori WKP Nasional</Link></li>
              <li><Link href="/atlas?layer=fields" class="hover:text-geonusa-accent transition-colors">Sebaran Lapangan Panas Bumi</Link></li>
              <li><Link href="/atlas?layer=wells" class="hover:text-geonusa-accent transition-colors">Inventaris Sumur Eksplorasi & Produksi</Link></li>
              <li><Link href="/atlas?layer=manifestations" class="hover:text-geonusa-accent transition-colors">Pemetaan Manifestasi Termal</Link></li>
              <li><Link href="/atlas?layer=powerPlants" class="hover:text-geonusa-accent transition-colors">Pusat Listrik Tenaga Panas Bumi (PLTP)</Link></li>
              <li><Link href="/atlas?layer=geology" class="hover:text-geonusa-accent transition-colors">Struktur Patahan & Busur Vulkanik</Link></li>
            </ul>
          </div>

          <div>
            <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-3">Wilayah Kerja Panas Bumi (WKP)</h4>
            <ul class="space-y-2 text-xs text-slate-300">
              <li><Link href="/wkp/wkp-kamojang-darajat" class="hover:text-geonusa-accent transition-colors">WKP Kamojang - Darajat</Link></li>
              <li><Link href="/wkp/wkp-wayang-windu" class="hover:text-geonusa-accent transition-colors">WKP Wayang Windu</Link></li>
              <li><Link href="/wkp/wkp-dieng" class="hover:text-geonusa-accent transition-colors">WKP Dieng</Link></li>
              <li><Link href="/wkp/wkp-sarulla" class="hover:text-geonusa-accent transition-colors">WKP Sarulla</Link></li>
              <li><Link href="/wkp/wkp-ulubelu" class="hover:text-geonusa-accent transition-colors">WKP Ulubelu</Link></li>
              <li><Link href="/wkp/wkp-lahendong-tompaso" class="hover:text-geonusa-accent transition-colors">WKP Lahendong - Tompaso</Link></li>
              <li><Link href="/wkp/wkp-patuha" class="hover:text-geonusa-accent transition-colors">WKP Patuha</Link></li>
              <li><Link href="/wkp/wkp-gunung-salak" class="hover:text-geonusa-accent transition-colors">WKP Gunung Salak</Link></li>
            </ul>
          </div>

          <div>
            <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-3">Tata Kelola & Standar Data</h4>
            <ul class="space-y-2 text-xs text-slate-300">
              <li><span class="text-white font-medium">Sistem Referensi:</span> EPSG:4326 (WGS 84) GIS Standard.</li>
              <li><span class="text-white font-medium">Rujukan Resmi:</span> Ditjen EBTKE Kementerian ESDM RI.</li>
              <li><span class="text-white font-medium">Prinsip Provenance:</span> Setiap polygon dan titik terverifikasi dokumen legal.</li>
              <li><span class="text-white font-medium">Integritas Geospasial:</span> Bebas data fiktif dan batas imajiner.</li>
              <li class="pt-2 text-2xs text-slate-400">© {{ new Date().getFullYear() }} GEONUSA. Geothermal Energy Nusantara.</li>
            </ul>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

