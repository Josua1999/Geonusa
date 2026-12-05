<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import type { SharedProps } from '@/Types'

const page = usePage<SharedProps>()
const mobileMenuOpen = ref(false)
const isScrolled = ref(false)

// Language Switcher State (ID / EN)
const isLangOpen = ref(false)
const currentLang = ref<'ID' | 'EN'>('ID')

const selectLang = (lang: 'ID' | 'EN') => {
  currentLang.value = lang
  try {
    localStorage.setItem('geonusa_lang', lang)
  } catch (e) {}
  isLangOpen.value = false
}

const closeLangDropdown = (e: MouseEvent) => {
  const target = e.target as HTMLElement | null
  if (target && !target.closest('.lang-switcher-container')) {
    isLangOpen.value = false
  }
}

const handleScroll = () => {
  if (typeof window === 'undefined') return
  isScrolled.value = window.scrollY > 20
}

watch(
  () => page.url,
  () => {
    handleScroll()
  }
)

onMounted(() => {
  try {
    const saved = localStorage.getItem('geonusa_lang') as 'ID' | 'EN' | null
    if (saved === 'ID' || saved === 'EN') {
      currentLang.value = saved
    }
  } catch (e) {}
  handleScroll()
  window.addEventListener('scroll', handleScroll, { passive: true })
  window.addEventListener('click', closeLangDropdown)
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
  window.removeEventListener('click', closeLangDropdown)
})

const navigation = [
  { name: 'Beranda', href: '/' },
  { name: 'Geothermal Atlas', href: '/atlas' },
  { name: 'WKP Explorer', href: '/wkp' },
  { name: 'Tentang GEONUSA', href: '/about' },
]

const isActive = (href: string) => {
  const currentPath = page.url.split('?')[0].split('#')[0]
  if (href === '/') {
    return currentPath === '/'
  }
  return currentPath.startsWith(href)
}
</script>

<template>
  <div
    :class="page.url.startsWith('/atlas')
      ? 'h-screen w-full flex flex-col overflow-hidden bg-geonusa-bg text-geonusa-text selection:bg-geonusa-accent/20 selection:text-geonusa-primary'
      : 'min-h-screen flex flex-col bg-geonusa-bg text-geonusa-text selection:bg-geonusa-accent/20 selection:text-geonusa-primary'"
  >
    <!-- Floating Responsive Navbar (Symmetric 3-Pill Frosted Glass Architecture) -->
    <header
      class="z-50 px-4 sm:px-6 lg:px-8 pointer-events-none transition-all duration-300 ease-out"
      :class="(page.url.split('?')[0] === '/' || page.url.split('?')[0] === '/about' || page.url.split('?')[0].startsWith('/wkp/') || page.url.startsWith('/atlas'))
        ? 'fixed top-4 left-0 right-0'
        : 'sticky top-4'"
    >
      <div class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between md:grid md:grid-cols-[1fr_auto_1fr] md:items-center md:gap-4">
          <!-- Kiri: Brand Logo GEONUSA (Clean Natural Brand Mark, Tanpa Kapsul & Tanpa Bayangan Putih) -->
          <div class="flex items-center shrink-0 md:justify-self-start">
            <Link
              href="/"
              class="pointer-events-auto h-11 inline-flex items-center group focus:outline-none"
              aria-label="GEONUSA Beranda"
            >
              <img
                src="/logo geonusa.png"
                alt="GEONUSA — Geothermal Energy Nusantara Institute"
                class="h-9 sm:h-10 w-auto object-contain select-none transition-transform duration-200 group-hover:scale-[1.03]"
              />
            </Link>
          </div>

          <!-- Pill Tengah: Main Navigation Capsule (Centered, Smooth Google Sans Display Typography) -->
          <nav
            class="hidden md:inline-flex pointer-events-auto h-11 items-center gap-0.5 p-1 backdrop-blur-2xl rounded-full ring-1 ring-[#142608]/[0.06] transition-all duration-300 md:justify-self-center"
            :class="isScrolled
              ? 'bg-white/96 shadow-[0_10px_32px_-6px_rgba(20,38,8,0.14),0_2px_10px_-2px_rgba(20,38,8,0.06)]'
              : 'bg-white/92 shadow-[0_8px_28px_-6px_rgba(20,38,8,0.12),0_2px_8px_-2px_rgba(20,38,8,0.05)]'"
            aria-label="Navigasi Utama"
          >
            <Link
              v-for="item in navigation"
              :key="item.name"
              :href="item.href"
              class="h-9 px-4 inline-flex items-center rounded-full font-display text-[13.5px] font-medium tracking-[-0.01em] whitespace-nowrap transition-all duration-200 select-none"
              :class="isActive(item.href)
                ? 'bg-[#142608] text-white shadow-[0_2px_8px_rgba(20,38,8,0.2)]'
                : 'text-[#3B4B39] hover:text-[#142608] hover:bg-[#142608]/[0.05]'"
            >
              {{ item.name }}
            </Link>
          </nav>

          <!-- Pill Kanan: Action Capsule (Language Switcher + Auth CTA, Uniform h-11 Height) -->
          <div class="hidden sm:flex items-center md:justify-self-end">
            <div
              class="pointer-events-auto h-11 inline-flex items-center gap-1 p-1 backdrop-blur-2xl rounded-full ring-1 ring-[#142608]/[0.06] transition-all duration-300"
              :class="isScrolled
                ? 'bg-white/96 shadow-[0_10px_32px_-6px_rgba(20,38,8,0.14),0_2px_10px_-2px_rgba(20,38,8,0.06)]'
                : 'bg-white/92 shadow-[0_8px_28px_-6px_rgba(20,38,8,0.12),0_2px_8px_-2px_rgba(20,38,8,0.05)]'"
            >
              <!-- Language Dropdown Trigger (ID / EN) -->
              <div class="relative lang-switcher-container">
                <button
                  type="button"
                  @click.stop="isLangOpen = !isLangOpen"
                  class="h-9 px-3 inline-flex items-center gap-1.5 rounded-full font-display text-[12.5px] font-semibold text-[#233620] hover:bg-[#142608]/[0.05] transition-all duration-200 select-none cursor-pointer focus:outline-none"
                  title="Pilih Bahasa / Select Language"
                  aria-label="Pilih Bahasa / Select Language"
                >
                  <!-- Indonesian Flag Badge -->
                  <span
                    v-if="currentLang === 'ID'"
                    class="relative inline-flex flex-col w-[17px] h-[12px] rounded-[2.5px] overflow-hidden shrink-0 ring-1 ring-black/10"
                  >
                    <span class="w-full h-1/2 bg-[#E70011]"></span>
                    <span class="w-full h-1/2 bg-white"></span>
                  </span>

                  <!-- English (UK) Flag Badge -->
                  <svg
                    v-else
                    class="w-[17px] h-[12px] rounded-[2.5px] overflow-hidden shrink-0 ring-1 ring-black/10"
                    viewBox="0 0 60 30"
                    xmlns="http://www.w3.org/2000/svg"
                  >
                    <rect width="60" height="30" fill="#012169"/>
                    <path d="M0 0 L60 30 M60 0 L0 30" stroke="#fff" stroke-width="6"/>
                    <path d="M0 0 L60 30 M60 0 L0 30" stroke="#C8102E" stroke-width="2"/>
                    <path d="M30 0 V30 M0 15 H60" stroke="#fff" stroke-width="10"/>
                    <path d="M30 0 V30 M0 15 H60" stroke="#C8102E" stroke-width="6"/>
                  </svg>

                  <span class="tracking-tight">{{ currentLang }}</span>

                  <svg
                    class="w-3 h-3 text-[#6E7E6C] transition-transform duration-200"
                    :class="isLangOpen ? 'rotate-180' : ''"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2.2"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>

                <!-- Language Options Dropdown Menu -->
                <transition
                  enter-active-class="transition duration-150 ease-out"
                  enter-from-class="opacity-0 translate-y-1 scale-95"
                  enter-to-class="opacity-100 translate-y-0 scale-100"
                  leave-active-class="transition duration-100 ease-in"
                  leave-from-class="opacity-100 translate-y-0 scale-100"
                  leave-to-class="opacity-0 translate-y-1 scale-95"
                >
                  <div
                    v-if="isLangOpen"
                    class="absolute right-0 top-full mt-2.5 w-28 bg-white/98 backdrop-blur-2xl rounded-2xl ring-1 ring-[#142608]/[0.07] shadow-[0_12px_30px_-6px_rgba(20,38,8,0.16)] p-1 z-50 text-left select-none pointer-events-auto"
                  >
                    <button
                      type="button"
                      @click="selectLang('ID')"
                      class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-xl font-display text-xs font-semibold transition-all text-left"
                      :class="currentLang === 'ID' ? 'bg-[#142608]/[0.06] text-[#142608]' : 'text-[#4A5A48] hover:bg-[#142608]/[0.04] hover:text-[#142608]'"
                    >
                      <div class="flex items-center gap-2">
                        <span class="relative inline-flex flex-col w-[17px] h-[12px] rounded-[2px] overflow-hidden shrink-0 ring-1 ring-black/10">
                          <span class="w-full h-1/2 bg-[#E70011]"></span>
                          <span class="w-full h-1/2 bg-white"></span>
                        </span>
                        <span>ID</span>
                      </div>
                      <svg v-if="currentLang === 'ID'" class="w-3.5 h-3.5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                      </svg>
                    </button>

                    <button
                      type="button"
                      @click="selectLang('EN')"
                      class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-xl font-display text-xs font-semibold transition-all text-left"
                      :class="currentLang === 'EN' ? 'bg-[#142608]/[0.06] text-[#142608]' : 'text-[#4A5A48] hover:bg-[#142608]/[0.04] hover:text-[#142608]'"
                    >
                      <div class="flex items-center gap-2">
                        <svg class="w-[17px] h-[12px] rounded-[2px] overflow-hidden shrink-0 ring-1 ring-black/10" viewBox="0 0 60 30" xmlns="http://www.w3.org/2000/svg">
                          <rect width="60" height="30" fill="#012169"/>
                          <path d="M0 0 L60 30 M60 0 L0 30" stroke="#fff" stroke-width="6"/>
                          <path d="M0 0 L60 30 M60 0 L0 30" stroke="#C8102E" stroke-width="2"/>
                          <path d="M30 0 V30 M0 15 H60" stroke="#fff" stroke-width="10"/>
                          <path d="M30 0 V30 M0 15 H60" stroke="#C8102E" stroke-width="6"/>
                        </svg>
                        <span>EN</span>
                      </div>
                      <svg v-if="currentLang === 'EN'" class="w-3.5 h-3.5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                      </svg>
                    </button>
                  </div>
                </transition>
              </div>

              <!-- Auth Buttons -->
              <template v-if="page.props.auth?.user">
                <Link
                  v-if="page.props.auth.user.role === 'admin'"
                  href="/admin"
                  class="h-9 px-3.5 inline-flex items-center rounded-full font-display text-[13px] font-semibold text-[#233620] hover:bg-[#142608]/[0.05] transition-all"
                >
                  Admin
                </Link>
                <Link
                  href="/logout"
                  method="post"
                  as="button"
                  class="h-9 px-4 inline-flex items-center justify-center rounded-full bg-[#C9F330] hover:bg-[#BAE622] active:scale-[0.98] text-[#142608] font-display text-[13px] font-semibold shadow-[0_2px_10px_rgba(163,217,34,0.28)] transition-all duration-200 cursor-pointer"
                >
                  Keluar
                </Link>
              </template>
              <template v-else>
                <Link
                  href="/login"
                  class="h-9 px-4 inline-flex items-center justify-center rounded-full bg-[#C9F330] hover:bg-[#BAE622] active:scale-[0.98] text-[#142608] font-display text-[13px] font-semibold shadow-[0_2px_10px_rgba(163,217,34,0.28)] transition-all duration-200"
                >
                  Login
                </Link>
              </template>
            </div>
          </div>

          <!-- Mobile Hamburger Toggle -->
          <div class="flex md:hidden items-center">
            <button
              @click="mobileMenuOpen = !mobileMenuOpen"
              class="pointer-events-auto h-11 w-11 inline-flex items-center justify-center bg-white/92 backdrop-blur-2xl rounded-full ring-1 ring-[#142608]/[0.06] shadow-[0_8px_24px_-6px_rgba(20,38,8,0.12)] text-[#233620] hover:text-[#142608] transition-all duration-200"
              aria-label="Toggle menu"
            >
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Mobile Dropdown -->
        <transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 -translate-y-2 scale-[0.97]"
          enter-to-class="opacity-100 translate-y-0 scale-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100 translate-y-0 scale-100"
          leave-to-class="opacity-0 -translate-y-2 scale-[0.97]"
        >
          <div v-if="mobileMenuOpen" class="pointer-events-auto md:hidden mt-2.5 p-3 bg-white/96 backdrop-blur-2xl rounded-3xl ring-1 ring-[#142608]/[0.06] shadow-[0_14px_34px_-8px_rgba(20,38,8,0.16)] space-y-1">
            <Link
              v-for="item in navigation"
              :key="item.name"
              :href="item.href"
              @click="mobileMenuOpen = false"
              class="block px-4 py-2.5 rounded-2xl font-display text-[13.5px] font-medium transition-all duration-150"
              :class="isActive(item.href)
                ? 'bg-[#142608] text-white'
                : 'text-[#3B4B39] hover:bg-[#142608]/[0.05] hover:text-[#142608]'"
            >
              {{ item.name }}
            </Link>
            <div class="pt-2.5 mt-1.5 border-t border-[#EFF3EA] flex items-center justify-between px-1">
              <!-- Mobile Language Toggle -->
              <div class="inline-flex items-center p-0.5 bg-[#F4F7F0] rounded-full ring-1 ring-[#142608]/[0.06]">
                <button
                  type="button"
                  @click="selectLang('ID')"
                  class="flex items-center gap-1.5 px-2.5 py-1 rounded-full font-display text-[11.5px] font-semibold transition-all"
                  :class="currentLang === 'ID' ? 'bg-white text-[#142608] shadow-xs' : 'text-[#5A6B58] hover:text-[#142608]'"
                >
                  <span class="relative inline-flex flex-col w-[16px] h-[11px] rounded-[2px] overflow-hidden shrink-0 ring-1 ring-black/10">
                    <span class="w-full h-1/2 bg-[#E70011]"></span>
                    <span class="w-full h-1/2 bg-white"></span>
                  </span>
                  <span>ID</span>
                </button>
                <button
                  type="button"
                  @click="selectLang('EN')"
                  class="flex items-center gap-1.5 px-2.5 py-1 rounded-full font-display text-[11.5px] font-semibold transition-all"
                  :class="currentLang === 'EN' ? 'bg-white text-[#142608] shadow-xs' : 'text-[#5A6B58] hover:text-[#142608]'"
                >
                  <svg class="w-[16px] h-[11px] rounded-[2px] overflow-hidden shrink-0 ring-1 ring-black/10" viewBox="0 0 60 30" xmlns="http://www.w3.org/2000/svg">
                    <rect width="60" height="30" fill="#012169"/>
                    <path d="M0 0 L60 30 M60 0 L0 30" stroke="#fff" stroke-width="6"/>
                    <path d="M0 0 L60 30 M60 0 L0 30" stroke="#C8102E" stroke-width="2"/>
                    <path d="M30 0 V30 M0 15 H60" stroke="#fff" stroke-width="10"/>
                    <path d="M30 0 V30 M0 15 H60" stroke="#C8102E" stroke-width="6"/>
                  </svg>
                  <span>EN</span>
                </button>
              </div>
              <template v-if="page.props.auth?.user">
                <Link
                  href="/logout"
                  method="post"
                  as="button"
                  @click="mobileMenuOpen = false"
                  class="px-4 py-1.5 font-display text-xs font-semibold bg-[#C9F330] text-[#142608] rounded-full"
                >
                  Keluar
                </Link>
              </template>
              <template v-else>
                <Link
                  href="/login"
                  @click="mobileMenuOpen = false"
                  class="px-4 py-1.5 font-display text-xs font-semibold bg-[#C9F330] text-[#142608] rounded-full"
                >
                  Login
                </Link>
              </template>
            </div>
          </div>
        </transition>
      </div>
    </header>

    <!-- Main Content Slot -->
    <main :class="page.url.startsWith('/atlas') ? 'h-screen w-full relative overflow-hidden bg-geonusa-bg' : (page.url.split('?')[0] === '/' || page.url.split('?')[0] === '/about' || page.url.split('?')[0].startsWith('/wkp/') ? 'bg-geonusa-bg' : 'flex-1 bg-geonusa-bg')">
      <slot />
    </main>

    <!-- Footer (Minimalist, Clean, Fresh & Flush with Navbar) -->
    <footer
      v-if="!page.url.startsWith('/atlas')"
      class="bg-white px-4 sm:px-6 lg:px-8 text-slate-600"
      :class="(page.url.split('?')[0] === '/' || page.url.split('?')[0] === '/about') ? 'mt-0' : 'mt-14'"
    >
      <div class="max-w-7xl mx-auto py-12 sm:py-14">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-start">
          <!-- Brand Identity Column -->
          <div class="lg:col-span-5 space-y-3.5">
            <Link href="/" class="inline-flex items-center focus:outline-none group">
              <img
                src="/logo geonusa.png"
                alt="GEONUSA — Geothermal Energy Nusantara Institute"
                class="h-10 sm:h-11 w-auto object-contain transition-opacity group-hover:opacity-90"
              />
            </Link>

            <div class="space-y-1">
              <p class="text-xs sm:text-[13px] font-bold text-[#111C10] tracking-tight">
                GEONUSA &mdash; Geothermal Energy Nusantara Institute
              </p>
              <p class="text-xs sm:text-[13px] font-semibold text-[#5C9A11]">
                Mendekatkan Potensi pada Pemiliknya.
              </p>
            </div>

            <p class="text-xs sm:text-[13px] text-[#5A6B58] leading-relaxed max-w-sm">
              Platform informasi geospasial, eksplorasi wilayah kerja, dan pengetahuan panas bumi Indonesia.
            </p>
          </div>

          <!-- Minimalist 3-Column Navigation -->
          <div class="lg:col-span-7 flex flex-wrap sm:flex-nowrap justify-between gap-8 lg:pl-16">
            <div>
              <h4 class="text-xs font-bold text-[#111C10] tracking-tight mb-3.5">Eksplorasi</h4>
              <ul class="space-y-2.5 text-xs sm:text-[13px] text-[#5A6B58]">
                <li><Link href="/atlas" class="hover:text-[#5C9A11] transition-colors">Geothermal Atlas</Link></li>
                <li><Link href="/wkp" class="hover:text-[#5C9A11] transition-colors">Direktori WKP</Link></li>
                <li><Link href="/power-plants" class="hover:text-[#5C9A11] transition-colors">Pembangkit PLTP</Link></li>
                <li><Link href="/fields" class="hover:text-[#5C9A11] transition-colors">Lapangan Panas Bumi</Link></li>
              </ul>
            </div>

            <div>
              <h4 class="text-xs font-bold text-[#111C10] tracking-tight mb-3.5">Pengetahuan</h4>
              <ul class="space-y-2.5 text-xs sm:text-[13px] text-[#5A6B58]">
                <li><Link href="/research" class="hover:text-[#5C9A11] transition-colors">Publikasi dan Geosains</Link></li>
                <li><Link href="/data" class="hover:text-[#5C9A11] transition-colors">Katalog Data</Link></li>
                <li><Link href="/academy" class="hover:text-[#5C9A11] transition-colors">Pendidikan Panas Bumi</Link></li>
              </ul>
            </div>

            <div class="col-span-2 sm:col-span-1">
              <h4 class="text-xs font-bold text-[#111C10] tracking-tight mb-3.5">Institusi</h4>
              <ul class="space-y-2.5 text-xs sm:text-[13px] text-[#5A6B58]">
                <li><Link href="/about" class="hover:text-[#5C9A11] transition-colors">Tentang GEONUSA</Link></li>
                <li><Link href="/organizations" class="hover:text-[#5C9A11] transition-colors">Ekosistem Industri</Link></li>
                <li><Link href="/expedition" class="hover:text-[#5C9A11] transition-colors">Program dan Kegiatan</Link></li>
                <li><Link href="/contact" class="hover:text-[#5C9A11] transition-colors">Hubungi Kami</Link></li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Clean Bottom Copyright Bar -->
        <div class="mt-10 pt-6 border-t border-[#EFF3EA] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#8A998E]">
          <p>&copy; 2026 GEONUSA Institute. All rights reserved.</p>
          <p class="text-[11.5px] text-slate-400">Mendekatkan Potensi pada Pemiliknya.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

