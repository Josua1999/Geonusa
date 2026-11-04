<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import type { SharedProps } from '@/Types'

const page = usePage<SharedProps>()
const mobileMenuOpen = ref(false)
const atlasDropdownOpen = ref(false)
const langOpen = ref(false)

const isHome = computed(() => {
  const url = page.url.split('?')[0].split('#')[0]
  return url === '/' || url === ''
})

const navigation = [
  { name: 'Geothermal Atlas', href: '/atlas' },
  { name: 'WKP Directory', href: '/wkp' },
  { name: 'Riset & Publikasi', href: '/research' },
]
</script>

<template>
  <div class="min-h-screen flex flex-col bg-geonusa-bg text-geonusa-text selection:bg-geonusa-accent/20 selection:text-geonusa-primary">
    <!-- Top Header: Floating Island on Home, Sticky Clean on Other Pages -->
    <header
      v-if="isHome"
      class="absolute top-0 left-0 right-0 z-40 pt-5 px-4 sm:px-6 lg:px-8"
    >
      <div class="max-w-7xl mx-auto flex items-center justify-between">
        <!-- Left: Floating Rounded Logo Card -->
        <Link
          href="/"
          class="bg-white/95 backdrop-blur-md rounded-2xl p-2.5 sm:p-3 shadow-md border border-white/70 hover:shadow-lg transition-all flex items-center justify-center h-12 w-12 sm:h-14 sm:w-14 shrink-0 group"
          aria-label="GEONUSA Home"
        >
          <img
            src="/logo-icon.png"
            alt="GEONUSA"
            class="h-8 w-8 sm:h-9 sm:w-9 object-contain transition-transform group-hover:scale-105"
          />
        </Link>

        <!-- Center: Floating Capsule Navigation Pill (Desktop) -->
        <nav class="hidden lg:flex items-center gap-6 xl:gap-8 bg-white/95 backdrop-blur-md rounded-full shadow-lg border border-white/70 px-8 py-3 text-sm font-semibold text-slate-800">
          <Link
            href="/"
            class="text-slate-950 font-bold hover:text-geonusa-primary transition-colors"
          >
            Beranda
          </Link>

          <!-- Atlas & Fitur Dropdown -->
          <div
            class="relative"
            @mouseenter="atlasDropdownOpen = true"
            @mouseleave="atlasDropdownOpen = false"
          >
            <button
              type="button"
              class="flex items-center gap-1.5 text-slate-700 hover:text-geonusa-primary transition-colors py-1 focus:outline-hidden cursor-pointer"
            >
              <span>Geothermal Atlas</span>
              <svg
                class="w-3.5 h-3.5 transition-transform"
                :class="atlasDropdownOpen ? 'rotate-180 text-geonusa-accent' : 'text-slate-400'"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <!-- Dropdown Popover -->
            <div
              v-show="atlasDropdownOpen"
              class="absolute top-full left-1/2 -translate-x-1/2 pt-2 w-72 z-50"
            >
              <div class="bg-white/98 backdrop-blur-md rounded-2xl shadow-xl border border-geonusa-border p-2 space-y-1">
                <Link
                  href="/atlas"
                  class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-geonusa-bg text-xs font-semibold text-geonusa-text group/item"
                >
                  <div class="w-8 h-8 rounded-lg bg-geonusa-accent/15 flex items-center justify-center text-geonusa-teal">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                  </div>
                  <div>
                    <div class="text-geonusa-primary font-bold">Buka Geothermal Atlas Penuh</div>
                    <div class="text-[10px] text-geonusa-muted font-normal">Peta WebGIS Interaktif &amp; Lapisan Spasial</div>
                  </div>
                </Link>

                <Link
                  href="/wkp"
                  class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-geonusa-bg text-xs font-semibold text-geonusa-text group/item"
                >
                  <div class="w-8 h-8 rounded-lg bg-geonusa-primary/10 flex items-center justify-center text-geonusa-primary">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                  </div>
                  <div>
                    <div class="text-geonusa-primary font-bold">Direktori WKP Nasional</div>
                    <div class="text-[10px] text-geonusa-muted font-normal">Database Wilayah Kerja Panas Bumi RI</div>
                  </div>
                </Link>

                <a
                  href="#peta-persebaran"
                  class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-geonusa-bg text-xs font-semibold text-geonusa-text group/item"
                >
                  <div class="w-8 h-8 rounded-lg bg-geonusa-teal/10 flex items-center justify-center text-geonusa-teal">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                  </div>
                  <div>
                    <div class="text-geonusa-primary font-bold">14 PLTP Komersial</div>
                    <div class="text-[10px] text-geonusa-muted font-normal">2.215 MW Kapasitas Terpasang</div>
                  </div>
                </a>
              </div>
            </div>
          </div>

          <Link
            href="/wkp"
            class="text-slate-700 hover:text-geonusa-primary transition-colors"
          >
            Direktori WKP
          </Link>

          <Link
            href="/research"
            class="text-slate-700 hover:text-geonusa-primary transition-colors"
          >
            Riset &amp; Publikasi
          </Link>

          <a
            href="#profil"
            class="text-slate-700 hover:text-geonusa-primary transition-colors"
          >
            Profil GEONUSA
          </a>
        </nav>

        <!-- Right: Language Pill & Atlas CTA -->
        <div class="flex items-center gap-3 shrink-0">
          <!-- Language Selector Pill (Desktop) -->
          <div
            class="relative hidden sm:block"
            @mouseenter="langOpen = true"
            @mouseleave="langOpen = false"
          >
            <button
              type="button"
              class="bg-white/95 backdrop-blur-md rounded-full px-4 py-2.5 text-xs font-bold text-slate-800 shadow-md border border-white/70 flex items-center gap-1.5 hover:bg-white transition-all cursor-pointer"
            >
              <span class="text-sm">🇮🇩</span>
              <span>ID</span>
              <svg class="w-3 h-3 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <!-- Language options popover -->
            <div v-show="langOpen" class="absolute right-0 top-full pt-2 w-36 z-50">
              <div class="bg-white rounded-xl shadow-lg border border-geonusa-border p-1.5 text-xs font-medium">
                <div class="px-3 py-1.5 rounded-lg bg-geonusa-bg text-geonusa-primary font-bold flex items-center justify-between">
                  <span>🇮🇩 Indonesia</span>
                  <span>✓</span>
                </div>
                <div class="px-3 py-1.5 rounded-lg text-slate-400 font-medium flex items-center justify-between opacity-70 cursor-not-allowed">
                  <span>🇬🇧 English</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Explore Atlas / Login CTA Button -->
          <Link
            href="/atlas"
            class="bg-[#82B82E] hover:bg-[#74a627] text-slate-900 font-bold px-6 py-2.5 rounded-full text-xs sm:text-sm shadow-md transition-all active:scale-95 inline-flex items-center gap-2"
          >
            <svg class="w-4 h-4 text-slate-900" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
            </svg>
            <span>Explore Atlas</span>
          </Link>

          <!-- Mobile Hamburger Pill -->
          <div class="flex lg:hidden items-center">
            <button
              @click="mobileMenuOpen = !mobileMenuOpen"
              class="p-2.5 bg-white/95 backdrop-blur-md rounded-2xl shadow-md border border-white/70 text-slate-800 hover:text-geonusa-primary"
              aria-label="Toggle menu"
            >
              <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Dropdown Menu for Home -->
      <div v-if="mobileMenuOpen" class="lg:hidden mt-3 max-w-7xl mx-auto">
        <div class="bg-white/98 backdrop-blur-md rounded-2xl p-4 shadow-2xl border border-geonusa-border space-y-2">
          <Link
            href="/"
            @click="mobileMenuOpen = false"
            class="block px-3 py-2 rounded-xl text-sm font-bold text-geonusa-primary hover:bg-geonusa-bg"
          >
            Beranda
          </Link>
          <Link
            href="/atlas"
            @click="mobileMenuOpen = false"
            class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-800 hover:bg-geonusa-bg flex items-center justify-between"
          >
            <span>Geothermal Atlas (WebGIS)</span>
            <span class="text-2xs bg-geonusa-accent/20 text-geonusa-teal px-2 py-0.5 rounded font-bold">Interactive</span>
          </Link>
          <Link
            href="/wkp"
            @click="mobileMenuOpen = false"
            class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-800 hover:bg-geonusa-bg"
          >
            Direktori WKP Nasional
          </Link>
          <a
            href="#peta-persebaran"
            @click="mobileMenuOpen = false"
            class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-800 hover:bg-geonusa-bg"
          >
            14 PLTP Komersial (2.215 MW)
          </a>
          <Link
            href="/research"
            @click="mobileMenuOpen = false"
            class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-800 hover:bg-geonusa-bg"
          >
            Riset &amp; Publikasi
          </Link>
          <a
            href="#profil"
            @click="mobileMenuOpen = false"
            class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-800 hover:bg-geonusa-bg"
          >
            Profil GEONUSA
          </a>
          <div class="pt-3 border-t border-geonusa-border flex items-center justify-between">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 px-2 py-1">
              <span>🇮🇩 ID</span>
              <span class="text-slate-400 font-normal">| EN</span>
            </div>
            <Link
              href="/atlas"
              @click="mobileMenuOpen = false"
              class="px-5 py-2 rounded-full font-bold text-slate-900 bg-[#82B82E] text-xs shadow-md"
            >
              Explore Atlas →
            </Link>
          </div>
        </div>
      </div>
    </header>

    <!-- Standard Sticky Header on Non-Home Pages -->
    <header
      v-else
      class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-geonusa-border"
    >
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

