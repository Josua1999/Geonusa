<script setup lang="ts">
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'

interface HeroWkpItem {
  id: number
  name: string
  slug: string
  code?: string | null
  province?: string | null
  regency?: string | null
  island?: string | null
  area_km2?: number | null
  development_status?: string | null
  estimated_potential_mwe?: number | null
  proven_potential_mwe?: number | null
  installed_capacity_mw?: number | null
  power_plant_name?: string | null
  description?: string | null
  image_url?: string | null
  image_caption?: string | null
  image_source?: string | null
  fields_count?: number
  wells_count?: number
  power_plants_count?: number
  manifestations_count?: number
  developer?: { id: number; name: string; slug?: string } | null
  operator?: { id: number; name: string } | null
}

const props = defineProps<{
  wkps: {
    data: HeroWkpItem[]
    links: { url: string | null; label: string; active: boolean }[]
    current_page: number
    last_page: number
    from?: number | null
    to?: number | null
    total: number
  }
  heroWkps?: HeroWkpItem[]
  nearWkp?: { id: number; name: string; slug: string; province: string; island: string } | null
  nearbyWkps?: Array<{
    id: number
    name: string
    slug: string
    code?: string | null
    province: string
    island?: string | null
    distance_km: number
    development_status_label?: string
    estimated_potential_mwe?: number | string | null
  }>
  allGeojson?: unknown
  filters: {
    q: string
    island: string
    province: string
    status: string
    developer: string
    sort: string
  }
  options: {
    islands: string[]
    provinces: string[]
    developers: { id: number; name: string }[]
    statuses: { value: string; label: string }[]
  }
  totalCount: number
  summaryStats?: {
    operationalCount: number
    installedMw: number
    islandCounts: Record<string, number>
  }
}>()

const slides = computed<HeroWkpItem[]>(() => {
  if (props.heroWkps && props.heroWkps.length > 0) return props.heroWkps
  return (props.wkps?.data ?? []).filter((w) => w.development_status === 'operation')
})

const activeIndex = ref(0)
const viewportRef = ref<HTMLElement | null>(null)
const trackRef = ref<HTMLElement | null>(null)
const trackOffsetX = ref(0)
const isAnimating = ref(false)
const isDragging = ref(false)

const WKP_HERO_AUTO_MS = 5500
const WKP_HERO_SLIDE_MS = 520

type SlideMode = 'idle' | 'animating' | 'dragging'
type DragAxis = 'none' | 'pending' | 'horizontal' | 'vertical'

let mode: SlideMode = 'idle'
let pendingDir: -1 | 0 | 1 = 0
let autoTimerId: ReturnType<typeof setTimeout> | null = null
let transitionTimerId: ReturnType<typeof setTimeout> | null = null
let isUiHovered = false

let dragAxis: DragAxis = 'none'
let dragPointerId = -1
let dragStartX = 0
let dragStartY = 0
let dragStartTime = 0
let dragBaseOffsetX = 0
let suppressNextClick = false
let wheelLastTime = 0
let wheelPrevAbsDelta = 0
let wheelLastStepAt = 0

const wrapIndex = (idx: number): number => {
  const n = slides.value.length
  if (n === 0) return 0
  return ((idx % n) + n) % n
}

const visibleSlots = computed(() => {
  const list = slides.value
  const n = list.length
  if (n === 0) return []
  if (n === 1) {
    return [{ slotOffset: 0 as const, index: 0, wkp: list[0], key: `single-${list[0].id}` }]
  }

  return ([-1, 0, 1] as const).map((slotOffset) => {
    const idx = wrapIndex(activeIndex.value + slotOffset)
    const wkp = list[idx]
    return {
      slotOffset,
      index: idx,
      wkp,
      key: n >= 3 ? `wkp-${wkp.id}` : `slot-${slotOffset}-${wkp.id}`,
    }
  })
})

const getDevStatusLabel = (s?: string | null): string => {
  switch (s) {
    case 'operation':
      return 'Operasi'
    case 'development':
      return 'Eksploitasi'
    case 'construction':
      return 'Konstruksi'
    case 'feasibility_study':
      return 'Studi Kelayakan'
    case 'exploration':
      return 'Eksplorasi'
    case 'preliminary_survey':
      return 'Survei Pendahuluan'
    case 'identification':
      return 'Penetapan WKP'
    default:
      return 'Konsesi Aktif'
  }
}

const formatHeroTitle = (wkp: HeroWkpItem): string => {
  return String(wkp.name || 'Wilayah Kerja Panas Bumi').replace(/\s*-\s*/g, ' – ').trim()
}

const getHeroImageSrc = (wkp: HeroWkpItem): string => {
  if (wkp.image_url) return wkp.image_url
  const island = String(wkp.island || '').toLowerCase()
  if (island.includes('sumatera')) return '/images/pltp/pltp-sibayak.jpg'
  if (island.includes('sulawesi')) return '/images/pltp/pltp-lahendong.jpg'
  if (island.includes('bali') || island.includes('nusa')) return '/images/wkp/wkp-sembalun.jpg'
  if (island.includes('maluku') || island.includes('papua')) return '/images/pltp/pltp-ulumbu.jpg'
  return '/images/wkp/wkp-tangkuban-perahu.jpg'
}

const formatNumberId = (val?: number | null): string => {
  if (!val || Number(val) <= 0) return ''
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(Number(val))
}

const getHeroSubtitle = (wkp: HeroWkpItem): string => {
  const desc = String(wkp.description || '').trim()
  if (desc.length > 0) return desc
  const loc = [wkp.regency, wkp.province].filter(Boolean).join(', ') || wkp.island || 'Indonesia'
  const dev = wkp.developer?.name || wkp.operator?.name
  return dev
    ? `Wilayah kerja panas bumi di ${loc} yang dikelola bersama ${dev} untuk pengembangan energi bersih nasional.`
    : `Wilayah kerja panas bumi di ${loc} sebagai bagian dari potensi sumber daya panas bumi Nusantara.`
}

const getGlassCardCopy = (wkp: HeroWkpItem): string => {
  const parts: string[] = []
  const cap = formatNumberId(wkp.installed_capacity_mw)
  const pot = formatNumberId(wkp.proven_potential_mwe || wkp.estimated_potential_mwe)
  const area = formatNumberId(wkp.area_km2)

  if (cap) parts.push(`Kapasitas terpasang ${cap} MW`)
  if (pot) parts.push(`estimasi potensi ${pot} MWe`)
  if (area) parts.push(`luas wilayah ${area} km²`)

  const reg = [wkp.regency, wkp.province].filter(Boolean).join(', ')
  if (parts.length > 0) {
    const joined = parts.join(', ')
    return reg ? `${joined} di kawasan ${reg}.` : `${joined}.`
  }

  return reg
    ? `Konsesi panas bumi di ${reg} pada tahap ${getDevStatusLabel(wkp.development_status).toLowerCase()}.`
    : `Profil konsesi wilayah kerja panas bumi tahap ${getDevStatusLabel(wkp.development_status).toLowerCase()}.`
}

const preloadNearbySlides = () => {
  if (typeof window === 'undefined' || slides.value.length <= 1) return
  for (const offset of [-2, -1, 1, 2]) {
    const item = slides.value[wrapIndex(activeIndex.value + offset)]
    if (item) {
      const img = new Image()
      img.src = getHeroImageSrc(item)
    }
  }
}

const clearAutoTimer = () => {
  if (autoTimerId !== null) {
    clearTimeout(autoTimerId)
    autoTimerId = null
  }
}

const clearTransitionTimer = () => {
  if (transitionTimerId !== null) {
    clearTimeout(transitionTimerId)
    transitionTimerId = null
  }
}

const getViewportWidth = (): number => {
  return viewportRef.value?.clientWidth || (typeof window !== 'undefined' ? window.innerWidth : 1440)
}

const applyInstantOffset = (x: number) => {
  isAnimating.value = false
  trackOffsetX.value = x
  const track = trackRef.value
  if (track) {
    track.classList.remove('is-animating')
    track.style.transition = 'none'
    track.style.transform = `translate3d(${x.toFixed(2)}px, 0, 0)`
    void track.offsetWidth
    track.style.transition = ''
  }
}

const scheduleAutoAdvance = () => {
  clearAutoTimer()
  if (typeof window === 'undefined' || typeof document === 'undefined') return
  if (slides.value.length <= 1 || mode !== 'idle' || isUiHovered || document.hidden) return

  autoTimerId = setTimeout(() => {
    autoTimerId = null
    if (slides.value.length <= 1 || mode !== 'idle' || isUiHovered || document.hidden) return
    commitSlide(1)
  }, WKP_HERO_AUTO_MS)
}

const settleSlide = async () => {
  clearTransitionTimer()
  if (mode !== 'animating') return

  const committed = pendingDir
  pendingDir = 0
  if (committed !== 0) {
    activeIndex.value = wrapIndex(activeIndex.value + committed)
    await nextTick()
  }

  applyInstantOffset(0)
  mode = 'idle'
  preloadNearbySlides()
  scheduleAutoAdvance()
}

const commitSlide = (dir: -1 | 0 | 1) => {
  if (slides.value.length <= 1) return
  clearAutoTimer()
  clearTransitionTimer()

  const vw = getViewportWidth()
  pendingDir = dir
  mode = 'animating'
  isAnimating.value = true
  trackOffsetX.value = -dir * vw

  transitionTimerId = setTimeout(settleSlide, WKP_HERO_SLIDE_MS + 90)
}

const stepHeroSlide = (dir: -1 | 1) => {
  if (slides.value.length <= 1 || mode !== 'idle') return
  commitSlide(dir)
}

const onTrackTransitionEnd = (e: TransitionEvent) => {
  if (e.target !== trackRef.value || e.propertyName !== 'transform') return
  settleSlide()
}

const getLiveTranslateX = (): number => {
  const track = trackRef.value
  if (!track || typeof window === 'undefined') return trackOffsetX.value
  const computed = window.getComputedStyle(track).transform
  if (computed && computed !== 'none') {
    try {
      return new DOMMatrix(computed).m41
    } catch {
      return trackOffsetX.value
    }
  }
  return trackOffsetX.value
}

const onWheel = (e: WheelEvent) => {
  if (slides.value.length <= 1) return
  const absX = Math.abs(e.deltaX)
  const absY = Math.abs(e.deltaY)
  if (absX <= absY || absX < 4) return

  e.preventDefault()
  const now = performance.now()
  const gap = now - wheelLastTime
  const isNewImpulse = gap > 120 || absX > wheelPrevAbsDelta + 12

  if (mode === 'idle' && isNewImpulse && now - wheelLastStepAt >= 360) {
    wheelLastStepAt = now
    commitSlide(e.deltaX > 0 ? 1 : -1)
  }

  wheelLastTime = now
  wheelPrevAbsDelta = absX
}

const onPointerDown = (e: PointerEvent) => {
  if (slides.value.length <= 1) return
  if (e.pointerType === 'mouse' && e.button !== 0) return
  const target = e.target as HTMLElement | null
  if (target?.closest('button, a')) return

  clearAutoTimer()
  clearTransitionTimer()

  const liveX = getLiveTranslateX()
  if (mode === 'animating') {
    pendingDir = 0
    applyInstantOffset(liveX)
  }

  dragAxis = 'pending'
  dragPointerId = e.pointerId
  dragStartX = e.clientX
  dragStartY = e.clientY
  dragStartTime = performance.now()
  dragBaseOffsetX = liveX
  suppressNextClick = false
}

const onPointerMove = (e: PointerEvent) => {
  if (dragAxis === 'none' || dragAxis === 'vertical' || e.pointerId !== dragPointerId) return

  const dx = e.clientX - dragStartX
  const dy = e.clientY - dragStartY

  if (dragAxis === 'pending') {
    if (Math.max(Math.abs(dx), Math.abs(dy)) < 6) return
    if (Math.abs(dy) >= Math.abs(dx)) {
      dragAxis = 'vertical'
      mode = 'idle'
      return
    }
    dragAxis = 'horizontal'
    mode = 'dragging'
    isDragging.value = true
    isAnimating.value = false
    suppressNextClick = true
    if (e.pointerType === 'mouse') {
      viewportRef.value?.setPointerCapture?.(e.pointerId)
    }
  }

  if (dragAxis === 'horizontal') {
    const vw = getViewportWidth()
    trackOffsetX.value = Math.max(-vw, Math.min(vw, dragBaseOffsetX + dx))
  }
}

const finishPointerDrag = (e: PointerEvent) => {
  if (dragAxis === 'none' || e.pointerId !== dragPointerId) return

  const axis = dragAxis
  const dx = e.clientX - dragStartX
  const dt = Math.max(1, performance.now() - dragStartTime)
  const vx = dx / dt

  dragAxis = 'none'
  dragPointerId = -1
  isDragging.value = false

  if (viewportRef.value?.hasPointerCapture?.(e.pointerId)) {
    viewportRef.value.releasePointerCapture(e.pointerId)
  }

  if (axis === 'horizontal') {
    const totalDx = dragBaseOffsetX + dx
    const committed = Math.abs(totalDx) >= 56 || (Math.abs(vx) >= 0.25 && Math.abs(totalDx) >= 18)
    const dir: -1 | 0 | 1 = committed ? (totalDx < 0 ? 1 : -1) : 0
    commitSlide(dir)
    setTimeout(() => {
      suppressNextClick = false
    }, 60)
  } else {
    mode = 'idle'
    scheduleAutoAdvance()
  }
}

const onClickCapture = (e: MouseEvent) => {
  if (suppressNextClick) {
    e.preventDefault()
    e.stopPropagation()
    suppressNextClick = false
  }
}

const onInteractiveEnter = () => {
  isUiHovered = true
  clearAutoTimer()
}

const onInteractiveLeave = () => {
  isUiHovered = false
  if (mode === 'idle') scheduleAutoAdvance()
}

const onKeyDown = (e: KeyboardEvent) => {
  const tag = (document.activeElement as HTMLElement | null)?.tagName
  if (tag === 'INPUT' || tag === 'TEXTAREA') return
  if (e.key === 'ArrowRight') {
    stepHeroSlide(1)
  } else if (e.key === 'ArrowLeft') {
    stepHeroSlide(-1)
  }
}

const onVisibilityChange = () => {
  if (document.hidden) {
    clearAutoTimer()
  } else if (mode === 'idle') {
    scheduleAutoAdvance()
  }
}

onMounted(() => {
  preloadNearbySlides()
  scheduleAutoAdvance()
  if (typeof window !== 'undefined') {
    window.addEventListener('keydown', onKeyDown)
  }
  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', onVisibilityChange)
  }
})

onUnmounted(() => {
  clearAutoTimer()
  clearTransitionTimer()
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeyDown)
  }
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', onVisibilityChange)
  }
})
</script>

<template>
  <PublicLayout>
    <Head title="Wilayah Kerja Panas Bumi — GEONUSA Institute" />

    <section
      v-if="slides.length > 0"
      ref="viewportRef"
      class="wkp-hero-viewport relative h-[100dvh] w-full overflow-hidden bg-[#07160E] text-white select-none"
      :class="isDragging ? 'cursor-grabbing' : 'cursor-grab'"
      @wheel="onWheel"
      @pointerdown="onPointerDown"
      @pointermove="onPointerMove"
      @pointerup="finishPointerDrag"
      @pointercancel="finishPointerDrag"
      @dragstart.prevent
      @click.capture="onClickCapture"
    >
      <div
        ref="trackRef"
        class="wkp-hero-track relative w-full h-full"
        :class="{ 'is-animating': isAnimating }"
        :style="{ transform: `translate3d(${trackOffsetX.toFixed(2)}px, 0, 0)` }"
        @transitionend="onTrackTransitionEnd"
      >
        <article
          v-for="slot in visibleSlots"
          :key="slot.key"
          :aria-hidden="slot.slotOffset !== 0 ? 'true' : undefined"
          class="absolute inset-0 w-full h-full overflow-hidden"
          :style="{ transform: `translate3d(${slot.slotOffset * 100}%, 0, 0)` }"
        >
          <!-- Full-Bleed WKP Landscape Photograph (Crisp, Uncovered Natural Image — Zero Dark Overlay) -->
          <img
            :src="getHeroImageSrc(slot.wkp)"
            :alt="slot.wkp.name"
            class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none select-none"
            loading="eager"
            decoding="async"
            draggable="false"
          />

          <!-- Hero Content Overlay (Matches Mockup Composition) -->
          <div class="relative z-10 max-w-7xl mx-auto w-full h-full px-4 sm:px-6 lg:px-8 pt-24 pb-7 sm:pb-12 flex flex-col justify-end">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 lg:gap-10">
              <!-- Bottom-Left: Frosted Pill + Headline + Lime CTA with Circular Dark Arrow -->
              <div
                class="max-w-2xl space-y-4 sm:space-y-5"
                @mouseenter="onInteractiveEnter"
                @mouseleave="onInteractiveLeave"
              >
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-black/28 backdrop-blur-md border border-white/25 text-[11px] sm:text-xs font-medium text-white shadow-sm">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#C9F330] shrink-0"></span>
                  <span>{{ slot.wkp.province || slot.wkp.island || 'Indonesia' }} &middot; {{ getDevStatusLabel(slot.wkp.development_status) }}</span>
                </div>

                <h1 class="wkp-hero-text-shadow font-display text-3xl sm:text-5xl lg:text-[54px] font-medium text-white tracking-[-0.025em] leading-[1.08]">
                  {{ formatHeroTitle(slot.wkp) }}
                </h1>

                <div class="pt-1">
                  <Link
                    :href="`/wkp/${slot.wkp.slug}`"
                    :tabindex="slot.slotOffset !== 0 ? -1 : undefined"
                    draggable="false"
                    class="inline-flex items-center gap-3 pl-5 pr-2 py-2 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-semibold shadow-[0_10px_28px_rgba(201,243,48,0.28)] transition-all duration-200 hover:-translate-y-0.5 group"
                  >
                    <span>Lihat Profil WKP</span>
                    <span class="w-7 h-7 rounded-full bg-[#142608] text-white flex items-center justify-center transition-transform duration-200 group-hover:translate-x-0.5">
                      <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                      </svg>
                    </span>
                  </Link>
                </div>
              </div>

              <!-- Bottom-Right: Clean Arrows Above + Frosted Glass WKP Spec Card -->
              <div
                class="flex flex-col items-stretch sm:items-end gap-3 shrink-0 w-full sm:w-auto"
                @mouseenter="onInteractiveEnter"
                @mouseleave="onInteractiveLeave"
              >
                <div v-if="slides.length > 1" class="flex items-center justify-between sm:justify-end gap-3 px-0.5">
                  <span class="wkp-hero-text-shadow text-[11px] font-mono text-white/90 tabular-nums select-none">
                    {{ String(activeIndex + 1).padStart(2, '0') }} / {{ String(slides.length).padStart(2, '0') }}
                  </span>

                  <div class="inline-flex items-center gap-1">
                    <button
                      type="button"
                      :tabindex="slot.slotOffset !== 0 ? -1 : undefined"
                      @click.stop="stepHeroSlide(-1)"
                      aria-label="WKP sebelumnya"
                      class="w-8 h-8 rounded-full flex items-center justify-center text-white/90 hover:text-white hover:bg-black/25 backdrop-blur-xs transition-colors cursor-pointer wkp-hero-text-shadow"
                    >
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6-6-6 6-6" />
                      </svg>
                    </button>

                    <button
                      type="button"
                      :tabindex="slot.slotOffset !== 0 ? -1 : undefined"
                      @click.stop="stepHeroSlide(1)"
                      aria-label="WKP berikutnya"
                      class="w-8 h-8 rounded-full flex items-center justify-center text-white/90 hover:text-white hover:bg-black/25 backdrop-blur-xs transition-colors cursor-pointer wkp-hero-text-shadow"
                    >
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                      </svg>
                    </button>
                  </div>
                </div>

                <div class="w-full sm:w-[320px] md:w-[356px] rounded-2xl bg-black/30 backdrop-blur-md border border-white/18 p-5 sm:p-6 text-white shadow-[0_16px_42px_rgba(0,0,0,0.28)]">
                  <div class="flex items-center gap-2 text-xs font-semibold text-white/95">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#C9F330] shrink-0"></span>
                    <span class="truncate">{{ slot.wkp.developer?.name || slot.wkp.operator?.name || 'Konsesi Panas Bumi RI' }}</span>
                  </div>

                  <p class="mt-2.5 text-xs text-white/82 leading-relaxed line-clamp-3">
                    {{ getGlassCardCopy(slot.wkp) }}
                  </p>

                  <Link
                    :href="`/wkp/${slot.wkp.slug}`"
                    :tabindex="slot.slotOffset !== 0 ? -1 : undefined"
                    draggable="false"
                    class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/95 hover:text-[#C9F330] transition-colors group"
                  >
                    <span>Pelajari Lebih Lanjut</span>
                    <span class="transition-transform duration-200 group-hover:translate-x-0.5">&rarr;</span>
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </article>
      </div>
    </section>

    <section v-else class="h-[100dvh] w-full flex items-center justify-center bg-[#07160E] text-white px-4">
      <div class="text-center max-w-md space-y-4">
        <h1 class="font-display text-2xl font-semibold">Data Wilayah Kerja Belum Tersedia</h1>
        <p class="text-sm text-white/75">Tidak ada wilayah kerja panas bumi yang cocok dengan kriteria pencarian saat ini.</p>
        <Link
          href="/"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#C9F330] text-[#142608] text-xs font-semibold"
        >
          <span>Kembali ke Beranda</span>
          <span>&rarr;</span>
        </Link>
      </div>
    </section>

    <!-- Proximity Directory Panel (Moved from WKP Detail into WKP Directory via ?near=<slug>) -->
    <section v-if="nearWkp && nearbyWkps && nearbyWkps.length > 0" class="bg-[#F9FBF6] py-14 px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
          <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#5C9A11]">Direktori Kedekatan Geografis</span>
            <h2 class="font-display text-2xl font-bold text-[#111C10] mt-1">
              Wilayah Kerja Terdekat dari {{ nearWkp.name }}
            </h2>
          </div>
          <Link href="/wkp" class="text-xs font-semibold text-[#5C9A11] hover:underline">
            Tampilkan Semua WKP &rarr;
          </Link>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <Link
            v-for="rel in nearbyWkps"
            :key="rel.id"
            :href="`/wkp/${rel.slug}`"
            class="bg-white rounded-[24px] p-5 shadow-[0_10px_28px_rgba(20,38,8,0.045)] hover:shadow-[0_16px_38px_rgba(20,38,8,0.08)] transition-all flex flex-col justify-between gap-3"
          >
            <div>
              <div class="flex items-center justify-between gap-2 text-[11px]">
                <span class="font-mono font-bold text-[#5C9A11]">±{{ rel.distance_km }} km</span>
                <span class="text-[#6D827A]">{{ rel.province }}</span>
              </div>
              <h3 class="font-display text-base font-bold text-[#111C10] mt-2 leading-snug">{{ rel.name }}</h3>
            </div>
            <div class="pt-3 border-t border-[#EFF3EA] flex items-center justify-between text-xs text-[#6D827A]">
              <span>{{ rel.development_status_label || 'Aktif' }}</span>
              <span class="font-mono font-semibold text-[#111C10]">
                {{ rel.estimated_potential_mwe ? `${Number(rel.estimated_potential_mwe)} MWe` : '—' }}
              </span>
            </div>
          </Link>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>

<style scoped>
.wkp-hero-viewport {
  touch-action: pan-y;
  overscroll-behavior-x: contain;
}

.wkp-hero-track {
  will-change: transform;
}

.wkp-hero-track.is-animating {
  transition: transform 520ms cubic-bezier(0.22, 1, 0.36, 1);
}

.wkp-hero-text-shadow {
  text-shadow: 0 2px 14px rgba(0, 0, 0, 0.62), 0 1px 4px rgba(0, 0, 0, 0.45);
}
</style>
