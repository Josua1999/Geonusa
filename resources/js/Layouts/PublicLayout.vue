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

const footerColumns = [
  {
    title: 'Eksplorasi',
    links: [
      { label: 'Geothermal Atlas', href: '/atlas' },
      { label: 'Direktori WKP', href: '/wkp' },
      { label: 'Pembangkit PLTP', href: '/power-plants' },
      { label: 'Lapangan Panas Bumi', href: '/fields' },
      { label: 'Edukasi Panas Bumi', href: '/edukasi' },
    ],
  },
  {
    title: 'Institusi & Media',
    links: [
      { label: 'Tentang GEONUSA', href: '/about' },
      { label: 'Geothermal Podcast', href: '/podcast' },
      { label: 'Program dan Kegiatan', href: '/expedition' },
      { label: 'Hubungi Kami', href: '/contact' },
    ],
  },
] as const

const footerQuickLinks = [
  { label: 'Ekosistem Industri', href: '/organizations' },
  { label: 'Analitik Nasional', href: '/analytics' },
  { label: 'Peneliti & Pakar', href: '/researchers' },
  { label: 'Berita & Kajian', href: '/news' },
] as const

const footerWordmarkLetters = ['G', 'e', 'o', 'n', 'u', 's', 'a'] as const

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
    :class="(page.url.startsWith('/atlas') || page.url.split('?')[0] === '/wkp')
      ? 'h-[100dvh] w-full flex flex-col overflow-hidden bg-geonusa-bg text-geonusa-text selection:bg-geonusa-accent/20 selection:text-geonusa-primary'
      : 'min-h-screen flex flex-col bg-geonusa-bg text-geonusa-text selection:bg-geonusa-accent/20 selection:text-geonusa-primary'"
  >
    <!-- Floating Responsive Navbar (Symmetric 3-Pill Frosted Glass Architecture) -->
    <header
      class="z-50 px-4 sm:px-6 lg:px-8 pointer-events-none transition-all duration-300 ease-out"
      :class="(page.url.split('?')[0] === '/' || page.url.split('?')[0] === '/about' || page.url.split('?')[0] === '/wkp' || page.url.split('?')[0].startsWith('/wkp/') || page.url.startsWith('/atlas'))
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
                class="h-7 sm:h-9 md:h-10 w-auto object-contain select-none transition-transform duration-200 group-hover:scale-[1.03]"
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

          <!-- Kanan: Action Capsule (Language Switcher + Auth CTA) + Mobile Hamburger -->
          <div class="flex items-center gap-1.5 sm:gap-2 md:justify-self-end shrink-0">
            <div
              class="pointer-events-auto h-10 sm:h-11 inline-flex items-center gap-0.5 sm:gap-1 p-1 backdrop-blur-2xl rounded-full ring-1 ring-[#142608]/[0.06] transition-all duration-300"
              :class="isScrolled
                ? 'bg-white/96 shadow-[0_10px_32px_-6px_rgba(20,38,8,0.14),0_2px_10px_-2px_rgba(20,38,8,0.06)]'
                : 'bg-white/92 shadow-[0_8px_28px_-6px_rgba(20,38,8,0.12),0_2px_8px_-2px_rgba(20,38,8,0.05)]'"
            >
              <!-- Language Dropdown Trigger (ID / EN) -->
              <div class="relative lang-switcher-container">
                <button
                  type="button"
                  @click.stop="isLangOpen = !isLangOpen"
                  class="h-8 sm:h-9 px-2 sm:px-3 inline-flex items-center gap-1 sm:gap-1.5 rounded-full font-display text-[11.5px] sm:text-[12.5px] font-semibold text-[#233620] hover:bg-[#142608]/[0.05] transition-all duration-200 select-none cursor-pointer focus:outline-none"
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
                  class="h-8 sm:h-9 px-2.5 sm:px-3.5 inline-flex items-center rounded-full font-display text-[12px] sm:text-[13px] font-semibold text-[#233620] hover:bg-[#142608]/[0.05] transition-all"
                >
                  Admin
                </Link>
                <Link
                  href="/logout"
                  method="post"
                  as="button"
                  class="h-8 sm:h-9 px-3 sm:px-4 inline-flex items-center justify-center rounded-full bg-[#C9F330] hover:bg-[#BAE622] active:scale-[0.98] text-[#142608] font-display text-[12px] sm:text-[13px] font-semibold shadow-[0_2px_10px_rgba(163,217,34,0.28)] transition-all duration-200 cursor-pointer"
                >
                  Keluar
                </Link>
              </template>
              <template v-else>
                <Link
                  href="/login"
                  class="h-8 sm:h-9 px-3 sm:px-4 inline-flex items-center justify-center rounded-full bg-[#C9F330] hover:bg-[#BAE622] active:scale-[0.98] text-[#142608] font-display text-[12px] sm:text-[13px] font-semibold shadow-[0_2px_10px_rgba(163,217,34,0.28)] transition-all duration-200"
                >
                  Login
                </Link>
              </template>
            </div>

            <!-- Mobile Hamburger Toggle -->
            <button
              @click="mobileMenuOpen = !mobileMenuOpen"
              class="md:hidden pointer-events-auto h-10 w-10 sm:h-11 sm:w-11 inline-flex items-center justify-center bg-white/92 backdrop-blur-2xl rounded-full ring-1 ring-[#142608]/[0.06] shadow-[0_8px_24px_-6px_rgba(20,38,8,0.12)] text-[#233620] hover:text-[#142608] transition-all duration-200"
              aria-label="Toggle menu"
            >
              <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
    <main :class="(page.url.startsWith('/atlas') || page.url.split('?')[0] === '/wkp') ? 'h-[100dvh] w-full relative overflow-hidden bg-geonusa-bg' : (page.url.split('?')[0] === '/' || page.url.split('?')[0] === '/about' || page.url.split('?')[0].startsWith('/wkp/') ? 'bg-geonusa-bg' : 'flex-1 bg-geonusa-bg')">
      <slot />
    </main>

    <!-- Footer (Clean, Fresh, Shadowless Editorial Architecture on Default Canvas) -->
    <footer
      v-if="!page.url.startsWith('/atlas') && page.url.split('?')[0] !== '/wkp'"
      class="relative overflow-hidden bg-[#F9FBF6] text-[#111C10] px-4 sm:px-6 lg:px-8"
      :class="(page.url.split('?')[0] === '/' || page.url.split('?')[0] === '/about' || page.url.split('?')[0] === '/podcast' || page.url.split('?')[0].startsWith('/wkp/')) ? 'mt-0' : 'mt-14'"
    >
      <div class="relative z-10 max-w-7xl mx-auto pt-14 sm:pt-16 lg:pt-20 pb-7">
        <!-- Upper Grid: Brand & Contact Info (Left) + 2 Underline-Arrow Columns (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-start">
          <!-- Left Column: Brand Identity & Direct Contact Rows -->
          <div class="lg:col-span-5 space-y-6">
            <div class="space-y-3">
              <Link href="/" class="inline-flex items-center group focus:outline-none">
                <img
                  src="/logo geonusa.png"
                  alt="GEONUSA — Geothermal Energy Nusantara Institute"
                  class="h-10 sm:h-11 w-auto object-contain transition-opacity duration-200 group-hover:opacity-85"
                />
              </Link>

              <div class="text-xs sm:text-[13px] text-[#5A6B58] leading-[1.65] max-w-xs space-y-0.5">
                <p class="font-medium text-[#111C10]">Geothermal Energy Nusantara Institute</p>
                <p>Gedung Riset Energi Terbarukan Nusantara</p>
                <p>Jl. Ganesha No. 10, Bandung, Jawa Barat 40132</p>
              </div>
            </div>

            <!-- Direct Contact Rows (Clean Bare Icons Without Background Shapes) -->
            <div class="space-y-3 pt-1">
              <a
                href="mailto:contact@geonusa.org"
                class="group inline-flex items-center gap-3 text-xs sm:text-[13.5px] font-medium text-[#111C10] hover:text-[#78C20E] transition-colors duration-200"
              >
                <svg class="w-4 h-4 text-[#142608] group-hover:text-[#78C20E] shrink-0 transition-colors duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="2" y="4" width="20" height="16" rx="2" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                </svg>
                <span>contact@geonusa.org</span>
              </a>

              <div>
                <a
                  href="mailto:research@geonusa.org"
                  class="group inline-flex items-center gap-3 text-xs sm:text-[13.5px] font-medium text-[#111C10] hover:text-[#78C20E] transition-colors duration-200"
                >
                  <svg class="w-4 h-4 text-[#142608] group-hover:text-[#78C20E] shrink-0 transition-colors duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                  </svg>
                  <span>research@geonusa.org</span>
                </a>
              </div>

              <div>
                <Link
                  href="/contact"
                  class="group inline-flex items-center gap-3 text-xs sm:text-[13.5px] font-medium text-[#111C10] hover:text-[#78C20E] transition-colors duration-200"
                >
                  <svg class="w-4 h-4 text-[#142608] group-hover:text-[#78C20E] shrink-0 transition-colors duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                  </svg>
                  <span>Kolaborasi &amp; Layanan Informasi</span>
                </Link>
              </div>
            </div>
          </div>

          <!-- Right Columns: Two Balanced Architectural Lists with Hairline Dividers & Diagonal Arrows -->
          <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-10 sm:gap-12 lg:pl-8">
            <div v-for="column in footerColumns" :key="column.title">
              <h4 class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#8A998E] mb-3.5">
                {{ column.title }}
              </h4>
              <ul>
                <li v-for="item in column.links" :key="item.href">
                  <Link
                    :href="item.href"
                    class="group flex items-center justify-between py-3.5 border-b border-[#DCE7D1] hover:border-[#82B82E] transition-colors duration-200"
                  >
                    <span class="text-[13.5px] font-medium text-[#111C10] group-hover:text-[#78C20E] transition-colors duration-200">
                      {{ item.label }}
                    </span>
                    <svg class="w-3.5 h-3.5 text-[#5A6B58] group-hover:text-[#78C20E] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-all duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8" />
                    </svg>
                  </Link>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Giant Interactive Display Wordmark (Matched Beranda Hero Inter 700 Font + Letter-by-Letter Hover) -->
        <div class="mt-8 sm:mt-12 lg:mt-14 mb-2 sm:mb-3 flex justify-center overflow-hidden select-none">
          <div class="w-full text-center font-hero-wordmark leading-[0.86] text-[21.5vw] sm:text-[20vw] lg:text-[min(20vw,292px)] pb-3 sm:pb-4 whitespace-nowrap">
            <span
              v-for="(letter, idx) in footerWordmarkLetters"
              :key="idx"
              class="inline text-[#E1E9D8] hover:text-[#82B82E] transition-colors duration-300 ease-out cursor-default"
            >{{ letter }}</span>
          </div>
        </div>

        <!-- Bottom Bar: Quick Reference Links (Left) + Copyright (Right) -->
        <div class="pt-5 border-t border-[#DCE7D1]/70 flex flex-col md:flex-row items-center justify-between gap-3 text-[11.5px] text-[#6B7C69]">
          <div class="flex flex-wrap items-center justify-center md:justify-start gap-x-4 sm:gap-x-3 gap-y-1.5">
            <template v-for="(qLink, idx) in footerQuickLinks" :key="qLink.href">
              <span v-if="idx > 0" class="hidden sm:inline text-[#C8D4C2]" aria-hidden="true">|</span>
              <Link :href="qLink.href" class="hover:text-[#78C20E] transition-colors duration-200">{{ qLink.label }}</Link>
            </template>
          </div>

          <p class="text-center md:text-right text-[#768774]">
            &copy; 2026 GEONUSA Institute &mdash; Mendekatkan Potensi pada Pemiliknya.
          </p>
        </div>
      </div>
    </footer>
  </div>
</template>

