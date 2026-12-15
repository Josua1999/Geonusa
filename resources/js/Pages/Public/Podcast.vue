<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'

interface PodcastEpisode {
  id: number
  num: string
  topic: string
  title: string
  guest: string
  duration: string
  durationSeconds: number
  coverImage: string
  summary: string
}

interface PodcastReel {
  id: number
  title: string
  durationSeconds: number
  coverImage: string
  videoUrl?: string
  embedUrl?: string
}

const props = defineProps<{
  episodes: PodcastEpisode[]
  reels: PodcastReel[]
  heroImage: string
  spotlightImage: string
}>()

const activeIndex = ref(0)
const isPlaying = ref(false)
const elapsedSeconds = ref(0)
let playbackTimer: ReturnType<typeof setInterval> | null = null

const spotlightCard = {
  title: 'Dekatkan Potensi Pada Pemiliknya',
  summary:
    'Indonesia menyimpan sekitar 40% cadangan panas bumi dunia (~23–24 GW) yang sanggup memasok listrik bersih 24 jam penuh, namun baru sekitar 11% yang dimanfaatkan. Podcast ini mengajak publik mengenal kekayaan energi di tanah airnya sendiri.',
  targetIndex: 0,
}

const formatTime = (seconds: number): string => {
  const safe = Math.max(0, Math.floor(seconds))
  const mins = Math.floor(safe / 60)
  const secs = safe % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

const stopTimer = () => {
  if (playbackTimer) {
    clearInterval(playbackTimer)
    playbackTimer = null
  }
}

const startTimer = () => {
  stopTimer()
  playbackTimer = setInterval(() => {
    const current = props.episodes[activeIndex.value] ?? props.episodes[0]
    const total = current?.durationSeconds || 1
    if (elapsedSeconds.value + 1 >= total) {
      elapsedSeconds.value = 0
      isPlaying.value = false
      stopTimer()
      return
    }
    elapsedSeconds.value += 1
  }, 1000)
}

const toggleEpisodePlay = (idx: number) => {
  if (idx < 0 || idx >= props.episodes.length) return
  if (activeIndex.value === idx && isPlaying.value) {
    isPlaying.value = false
    stopTimer()
    return
  }
  if (activeIndex.value !== idx) {
    activeIndex.value = idx
    elapsedSeconds.value = 0
  }
  isPlaying.value = true
  startTimer()
}

const scrollToPlayerAndPlay = (idx?: number) => {
  if (typeof idx === 'number' && idx >= 0 && idx < props.episodes.length) {
    if (activeIndex.value !== idx) {
      activeIndex.value = idx
      elapsedSeconds.value = 0
    }
  }
  isPlaying.value = true
  startTimer()
  const el = document.getElementById('studio-player')
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }
}

// Reels Strip & Player Modal State
const reelsTrackRef = ref<HTMLElement | null>(null)
const canScrollReelsLeft = ref(false)
const canScrollReelsRight = ref(true)
const activeReelIndex = ref<number | null>(null)
const reelIsPlaying = ref(false)
const reelElapsed = ref(0)
let reelTimer: ReturnType<typeof setInterval> | null = null
let dragStartX = 0
let dragStartScrollLeft = 0
let dragMoved = false
let isPointerDragging = false

const updateReelsArrows = () => {
  const track = reelsTrackRef.value
  if (!track) return
  canScrollReelsLeft.value = track.scrollLeft > 8
  canScrollReelsRight.value = track.scrollLeft + track.clientWidth < track.scrollWidth - 8
}

const scrollReelsBy = (direction: number) => {
  const track = reelsTrackRef.value
  if (!track) return
  track.scrollBy({ left: direction * 380, behavior: 'smooth' })
}

const onReelsPointerDown = (e: PointerEvent) => {
  const track = reelsTrackRef.value
  if (!track || e.button !== 0) return
  isPointerDragging = true
  dragMoved = false
  dragStartX = e.clientX
  dragStartScrollLeft = track.scrollLeft
}

const onReelsPointerMove = (e: PointerEvent) => {
  if (!isPointerDragging) return
  const track = reelsTrackRef.value
  if (!track) return
  const dx = e.clientX - dragStartX
  if (Math.abs(dx) > 6) {
    dragMoved = true
    track.scrollLeft = dragStartScrollLeft - dx
  }
}

const onReelsPointerUp = () => {
  isPointerDragging = false
  setTimeout(() => {
    dragMoved = false
  }, 40)
}

const stopReelTimer = () => {
  if (reelTimer) {
    clearInterval(reelTimer)
    reelTimer = null
  }
}

const startReelTimer = () => {
  stopReelTimer()
  reelTimer = setInterval(() => {
    if (activeReelIndex.value === null) {
      stopReelTimer()
      return
    }
    const current = props.reels[activeReelIndex.value]
    const total = current?.durationSeconds || 1
    if (reelElapsed.value + 1 >= total) {
      if (activeReelIndex.value + 1 < props.reels.length) {
        activeReelIndex.value += 1
        reelElapsed.value = 0
      } else {
        reelElapsed.value = 0
        reelIsPlaying.value = false
        stopReelTimer()
      }
      return
    }
    reelElapsed.value += 1
  }, 1000)
}

const openReelModal = (idx: number) => {
  if (dragMoved || idx < 0 || idx >= props.reels.length) return
  activeReelIndex.value = idx
  reelElapsed.value = 0
  reelIsPlaying.value = true
  startReelTimer()
}

const closeReelModal = () => {
  activeReelIndex.value = null
  reelIsPlaying.value = false
  reelElapsed.value = 0
  stopReelTimer()
}

const toggleReelPlay = () => {
  if (activeReelIndex.value === null) return
  if (reelIsPlaying.value) {
    reelIsPlaying.value = false
    stopReelTimer()
  } else {
    reelIsPlaying.value = true
    startReelTimer()
  }
}

const stepReelModal = (delta: number) => {
  if (activeReelIndex.value === null || !props.reels.length) return
  const next = (activeReelIndex.value + delta + props.reels.length) % props.reels.length
  activeReelIndex.value = next
  reelElapsed.value = 0
  reelIsPlaying.value = true
  startReelTimer()
}

const onKeydown = (e: KeyboardEvent) => {
  if (activeReelIndex.value === null) return
  if (e.key === 'Escape') closeReelModal()
  if (e.key === 'ArrowRight') stepReelModal(1)
  if (e.key === 'ArrowLeft') stepReelModal(-1)
}

onMounted(() => {
  updateReelsArrows()
  window.addEventListener('resize', updateReelsArrows)
  window.addEventListener('keydown', onKeydown)
})

onUnmounted(() => {
  stopTimer()
  stopReelTimer()
  window.removeEventListener('resize', updateReelsArrows)
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Head title="Geothermal Podcast — GEONUSA Institute" />

  <PublicLayout>
    <!-- ===================================================================
         SECTION 1: EDITORIAL HERO LOCKUP + STUDIO FILM CARD
         Matched to editorial podcast reference in GEONUSA brand system
         =================================================================== -->
    <section class="pt-16 sm:pt-20 lg:pt-[84px] pb-10 sm:pb-12 bg-[#F9FBF6] px-2.5 sm:px-4 lg:px-5">
      <div class="max-w-7xl mx-auto px-1.5 sm:px-2 lg:px-3">
        <!-- Editorial Lockup Header (Matched Proportion 35.5% / 64.5%) -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 lg:gap-6 mb-5 sm:mb-7">
          <!-- Left Unified Landscape Mini Episode Card (Lowered Near Podcast Wordmark Baseline) -->
          <div class="w-full lg:w-[35.5%] flex flex-col justify-end lg:pb-4 shrink-0 order-2 lg:order-1">
            <button
              type="button"
              @click="scrollToPlayerAndPlay(0)"
              class="group/mini inline-flex items-center gap-3.5 sm:gap-4 text-left rounded-2xl p-2 -m-2 hover:bg-white transition-colors duration-200 cursor-pointer max-w-full"
            >
              <div class="w-28 sm:w-36 aspect-[16/10] rounded-2xl overflow-hidden bg-[#142608] shrink-0 shadow-[0_8px_22px_rgba(20,38,8,0.08)]">
                <img
                  :src="episodes[0]?.coverImage || heroImage"
                  alt="Sorotan Episode Terbaru"
                  class="w-full h-full object-cover object-center transition-transform duration-500 group-hover/mini:scale-105"
                />
              </div>
              <div class="space-y-1 min-w-0 max-w-[185px]">
                <div class="text-[11px] font-semibold text-[#5C9A11] tracking-tight">
                  0{{ episodes.length }} Seri &middot; 2026
                </div>
                <div class="text-xs sm:text-sm font-semibold text-[#111C10] leading-tight">
                  Episode Baru
                </div>
                <p class="text-[11px] sm:text-xs text-[#5A6B58] leading-snug line-clamp-2">
                  Diskusi geosains &amp; energi bersih Nusantara.
                </p>
              </div>
            </button>
          </div>

          <!-- Right Oversized Typographic Hero Title Filling Remaining ~64.5% to Right Edge -->
          <div class="w-full lg:w-[64.5%] flex flex-col justify-end min-w-0 order-1 lg:order-2">
            <div class="flex items-center gap-3 sm:gap-4 -mb-3 sm:-mb-5 lg:-mb-7 relative z-20">
              <span class="font-display text-2xl sm:text-3xl lg:text-[42px] font-medium text-[#111C10] tracking-[-0.03em] leading-none translate-y-0.5 lg:translate-y-1.5">
                Geothermal
              </span>

              <!-- Compact Outlined Double-Avatar Pill + Arrow Circle Resting Tight Against Wordmark -->
              <button
                type="button"
                @click="scrollToPlayerAndPlay()"
                aria-label="Putar episode podcast"
                class="inline-flex items-center -space-x-2 p-1 rounded-full border border-[#5C9A11] bg-transparent hover:border-[#4D7C0F] transition-all duration-200 cursor-pointer group/pill translate-y-0.5 lg:translate-y-1.5"
              >
                <span class="relative z-10 w-8 h-8 sm:w-9 sm:h-9 rounded-full overflow-hidden ring-[1.5px] ring-[#F9FBF6] bg-[#142608] shrink-0">
                  <img
                    :src="spotlightImage"
                    alt="Host Geothermal Podcast"
                    class="w-full h-full object-cover object-[50%_22%] scale-[1.35]"
                  />
                </span>
                <span class="relative z-20 w-8 h-8 sm:w-9 sm:h-9 rounded-full overflow-hidden ring-[1.5px] ring-[#F9FBF6] bg-[#142608] shrink-0">
                  <img
                    src="/images/tentang/team-josua-sondakh.jpg"
                    alt="Narasumber podcast"
                    class="w-full h-full object-cover object-[50%_18%] scale-[1.7]"
                  />
                </span>
                <span class="relative z-30 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#C9F330] group-hover/pill:bg-[#BAE622] text-[#142608] flex items-center justify-center shrink-0 transition-colors">
                  <svg class="w-4 h-4 transition-transform duration-200 group-hover/pill:translate-x-0.5 group-hover/pill:-translate-y-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8" />
                  </svg>
                </span>
              </button>
            </div>

            <h1 class="font-display font-medium text-[#1D241C] text-[clamp(5.2rem,22.8vw,9.2rem)] lg:text-[clamp(9.4rem,15.2vw,13.6rem)] leading-[0.76] pb-3 sm:pb-4 tracking-[-0.035em] select-none -ml-[0.03em]">
              podcast
            </h1>
          </div>
        </div>
      </div>

      <!-- Wide Near-Edge Studio Card Hero Frame -->
      <div class="max-w-[1520px] mx-auto">
        <button
          type="button"
          @click="scrollToPlayerAndPlay()"
          aria-label="Mulai mendengarkan Geothermal Podcast"
          class="group block w-full text-left relative rounded-[24px] sm:rounded-[34px] overflow-hidden bg-[#111613] aspect-[16/10] sm:aspect-[16/8] shadow-[0_16px_42px_rgba(20,38,8,0.08)] cursor-pointer"
        >
          <img
            :src="heroImage"
            alt="Geothermal Podcast Studio — GEONUSA Institute"
            class="w-full h-full object-cover object-center transition-transform duration-700 ease-out group-hover:scale-[1.02]"
          />

          <!-- Top-Left Pill Badge -->
          <span class="absolute top-4 left-4 sm:top-6 sm:left-6 z-10 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#C9F330] group-hover:bg-[#BAE622] text-[#142608] text-xs font-semibold tracking-tight transition-colors duration-200">
            <span class="w-4 h-4 rounded-full bg-[#142608] text-[#C9F330] flex items-center justify-center shrink-0">
              <svg class="w-2.5 h-2.5 block" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M6 3.5v17L20.5 12 6 3.5z" />
              </svg>
            </span>
            <span>{{ isPlaying ? 'Sedang Diputar' : 'Start Listening' }}</span>
          </span>

          <!-- Top-Right Subtle Studio Brand Mark -->
          <span class="absolute top-5 right-5 sm:top-6 sm:right-6 z-10 text-xs sm:text-sm font-medium text-white/90 tracking-tight">
            GEONUSA Studio&reg;
          </span>

          <!-- Centered White Play Circle -->
          <div class="absolute inset-0 z-10 flex items-center justify-center pointer-events-none">
            <span class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-white text-[#142608] flex items-center justify-center shadow-[0_12px_30px_rgba(0,0,0,0.28)] transition-transform duration-300 ease-out group-hover:scale-110">
              <svg v-if="!isPlaying" class="w-8 h-8 sm:w-9 sm:h-9 block" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M5.5 3.25v17.5L20 12 5.5 3.25z" />
              </svg>
              <svg v-else class="w-7 h-7 sm:w-8 sm:h-8 block" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <rect x="6" y="4.5" width="4.2" height="15" rx="1.2" />
                <rect x="13.8" y="4.5" width="4.2" height="15" rx="1.2" />
              </svg>
            </span>
          </div>
        </button>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 2: ABOUT PODCAST EDITORIAL STATEMENT & UNIFIED PILLAR CARD
         =================================================================== -->
    <section id="tentang-podcast" class="pt-6 sm:pt-10 pb-10 sm:pb-12 bg-[#F9FBF6] px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <!-- Section Header (Matched to Episode terbaru & Video reels) -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-6 mb-8 sm:mb-10">
          <h2 class="font-display text-3xl sm:text-4xl lg:text-[44px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
            Tentang <span class="text-[#5C9A11]">Geothermal Podcast</span>
          </h2>

          <p class="text-xs text-[#5A6B58] leading-relaxed max-w-sm">
            Ruang dialog terbuka mengenai potensi, geosains, dan peran energi panas bumi Nusantara.
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
          <!-- Left: Single Geothermal Podcast Spotlight Card -->
          <button
            type="button"
            @click="scrollToPlayerAndPlay(spotlightCard.targetIndex)"
            class="group/card lg:col-span-4 w-full text-left rounded-[26px] bg-white p-6 sm:p-7 shadow-[0_10px_30px_rgba(20,38,8,0.04)] hover:shadow-[0_16px_38px_rgba(20,38,8,0.07)] transition-all duration-200 flex flex-col justify-between gap-6 cursor-pointer"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="w-9 h-9 rounded-full bg-[#C9F330] group-hover/card:bg-[#BAE622] text-[#142608] flex items-center justify-center shrink-0 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                </svg>
              </span>
              <span class="w-7 h-7 rounded-full border border-[#142608]/10 text-[#5A6B58] group-hover/card:border-[#82B82E] group-hover/card:text-[#142608] flex items-center justify-center text-xs transition-colors">
                &nearr;
              </span>
            </div>

            <div class="space-y-2.5">
              <h3 class="font-display text-lg font-semibold text-[#111C10] group-hover/card:text-[#5C9A11] tracking-tight transition-colors">
                {{ spotlightCard.title }}
              </h3>
              <p class="text-xs text-[#5A6B58] leading-relaxed">
                {{ spotlightCard.summary }}
              </p>
            </div>
          </button>

          <div class="lg:col-span-8">
            <p class="font-display text-xl sm:text-3xl lg:text-[34px] font-medium leading-[1.28] tracking-[-0.02em] text-[#111C10]">
              Geothermal Podcast hadir untuk mendekatkan potensi panas bumi Nusantara kepada masyarakat pemiliknya.
              <span class="inline-flex align-middle mx-1.5 -rotate-3 rounded-lg overflow-hidden shadow-[0_6px_16px_rgba(20,38,8,0.12)] border-2 border-white">
                <img :src="episodes[0]?.coverImage || heroImage" alt="Lapangan panas bumi" class="w-12 h-8 sm:w-14 sm:h-9 object-cover" />
              </span>
              <span class="text-[#8A998E]">
                Lewat dialog terbuka bersama pakar, pelaku lapangan, dan generasi muda, wawasan panas bumi tersaji lebih jernih dan membumi.
              </span>
              <span class="inline-flex align-middle mx-1.5 rotate-2 rounded-lg overflow-hidden shadow-[0_6px_16px_rgba(20,38,8,0.12)] border-2 border-white">
                <img :src="spotlightImage" alt="Studio rekaman" class="w-12 h-8 sm:w-14 sm:h-9 object-cover object-[50%_26%]" />
              </span>
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 3: VERTICAL STACK OF LANDSCAPE EPISODE CARDS (#studio-player)
         Full-bleed 16:9 YouTube-safe video card + soft depth shadow
         =================================================================== -->
    <section id="studio-player" class="pt-6 sm:pt-10 pb-10 sm:pb-12 bg-[#F9FBF6] px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto">
        <!-- Section Header -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-6 mb-8 sm:mb-10">
          <h2 class="font-display text-3xl sm:text-4xl lg:text-[44px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
            Episode <span class="text-[#5C9A11]">terbaru</span>
          </h2>

          <p class="text-xs text-[#5A6B58] leading-relaxed max-w-sm">
            Pilih episode di bawah untuk langsung memutar diskusi seputar panas bumi Nusantara.
          </p>
        </div>

        <!-- Stacked Landscape Episode Cards -->
        <div class="space-y-6 sm:space-y-8">
          <article
            v-for="(episode, idx) in episodes"
            :key="episode.id"
            class="group/ep rounded-[28px] sm:rounded-[30px] overflow-hidden bg-white p-2 sm:p-2.5 shadow-[0_20px_50px_-12px_rgba(20,38,8,0.10),0_4px_16px_-2px_rgba(20,38,8,0.04)] grid grid-cols-1 lg:grid-cols-[38.5%_1fr] items-stretch gap-2 lg:gap-2.5"
          >
            <!-- Left Info Panel -->
            <div class="relative bg-white p-5 sm:p-6 lg:p-4 xl:p-8 flex flex-col justify-between gap-4 lg:gap-2.5 xl:gap-5 overflow-hidden order-2 lg:order-1">
              <!-- Subtle Bottom-Right Microphone Watermark -->
              <svg
                class="w-28 h-28 xl:w-32 xl:h-32 text-[#5C9A11]/[0.08] absolute -bottom-3 -right-2 pointer-events-none select-none"
                viewBox="0 0 24 24"
                fill="currentColor"
                aria-hidden="true"
              >
                <path d="M12 14a3 3 0 003-3V5a3 3 0 10-6 0v6a3 3 0 003 3zm5-3a1 1 0 10-2 0 3 3 0 11-6 0 1 1 0 10-2 0 5 5 0 004 4.9V19H9a1 1 0 100 2h6a1 1 0 100-2h-2v-3.1A5 5 0 0017 11z" />
              </svg>

              <!-- Top Row: Episode Pill + Waveform Circle + Chevron -->
              <div class="relative z-10 flex items-center justify-between gap-3">
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#F4FCE3] text-[#142608] text-xs sm:text-[13px] font-bold tracking-wider uppercase whitespace-nowrap">
                  <span
                    class="w-2 h-2 rounded-full shrink-0"
                    :class="activeIndex === idx && isPlaying ? 'bg-[#5C9A11] animate-ping' : 'bg-[#5C9A11]'"
                  ></span>
                  <span>EPISODE {{ Number(episode.num) }}</span>
                </span>

                <div class="flex items-center gap-2 shrink-0">
                  <span
                    class="w-9 h-9 xl:w-11 xl:h-11 rounded-full flex items-center justify-center transition-colors"
                    :class="activeIndex === idx && isPlaying ? 'bg-[#142608] text-[#C9F330]' : 'bg-[#C9F330] text-[#142608]'"
                  >
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 10v4m4-6v8m4-11v14m4-10v6m3-4v2" />
                    </svg>
                  </span>
                  <span class="text-sm xl:text-base font-bold text-[#5C9A11] tracking-tighter">&raquo;</span>
                </div>
              </div>

              <!-- Middle: Duration + Title + Play Episode Pill -->
              <div class="relative z-10 space-y-3 lg:space-y-2 xl:space-y-4 my-auto py-1">
                <div class="inline-flex items-center gap-2 text-sm xl:text-base font-mono font-medium text-[#5A6B58]">
                  <svg class="w-4 h-4 xl:w-[18px] xl:h-[18px] text-[#5C9A11] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                  </svg>
                  <span>{{ episode.duration }}</span>
                </div>

                <h3 class="font-display text-2xl sm:text-[26px] lg:text-[21px] xl:text-[30px] font-bold text-[#111C10] tracking-tight leading-[1.18]">
                  {{ episode.title }}
                </h3>

                <div class="pt-1">
                  <button
                    type="button"
                    @click="toggleEpisodePlay(idx)"
                    class="inline-flex items-center gap-2 px-6 py-2.5 xl:px-7 xl:py-3 rounded-full text-sm xl:text-[15px] font-bold transition-all duration-200 cursor-pointer active:scale-95"
                    :class="activeIndex === idx && isPlaying
                      ? 'bg-[#142608] text-[#C9F330] shadow-[0_6px_16px_rgba(20,38,8,0.2)]'
                      : 'bg-[#C9F330] hover:bg-[#BAE622] text-[#142608]'"
                  >
                    <span v-if="activeIndex === idx && isPlaying">Jeda &middot; {{ formatTime(elapsedSeconds) }}</span>
                    <span v-else>Putar Episode</span>
                  </button>
                </div>
              </div>

              <!-- Bottom: Speaker & Studio Platform Row -->
              <div class="relative z-10 space-y-2 pt-1">
                <div class="flex items-center gap-2 text-sm xl:text-[15px] font-semibold text-[#111C10] truncate">
                  <svg class="w-4 h-4 xl:w-[18px] xl:h-[18px] text-[#5C9A11] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                  </svg>
                  <span class="truncate">{{ episode.guest }}</span>
                </div>

                <div class="flex items-center gap-2.5 text-xs xl:text-[13px] font-medium text-[#738471]">
                  <span>Dengarkan di:</span>
                  <span class="inline-flex items-center gap-2 text-[#142608]">
                    <svg class="w-4 h-4 xl:w-[18px] xl:h-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <circle cx="12" cy="12" r="10" />
                    </svg>
                    <svg class="w-4 h-4 xl:w-[18px] xl:h-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <path d="M12 3a9 9 0 00-9 9v4a3 3 0 003 3h1a1 1 0 001-1v-4a1 1 0 00-1-1H5v-1a7 7 0 0114 0v1h-2a1 1 0 00-1 1v4a1 1 0 001 1h1a3 3 0 003-3v-4a9 9 0 00-9-9z" />
                    </svg>
                    <svg class="w-4 h-4 xl:w-[18px] xl:h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                      <path stroke-linecap="round" d="M4 10v4m4-6v8m4-10v12m4-9v6m4-4v2" />
                    </svg>
                  </span>
                </div>
              </div>
            </div>

            <!-- Right 16:9 YouTube Video Card Expanded Inside White Card with Premium Layered Shadow -->
            <button
              type="button"
              @click="toggleEpisodePlay(idx)"
              :aria-label="activeIndex === idx && isPlaying ? `Jeda video episode ${Number(episode.num)}` : `Putar video episode ${Number(episode.num)}`"
              class="group/vid self-center relative z-10 overflow-hidden rounded-[20px] bg-[#111C10] aspect-video w-full cursor-pointer order-1 lg:order-2 text-left ring-1 ring-[#142608]/[0.06] shadow-[-16px_6px_28px_-4px_rgba(17,28,16,0.28),0_14px_26px_-6px_rgba(17,28,16,0.26),0_3px_8px_rgba(17,28,16,0.16)]"
            >
              <img
                :src="episode.coverImage"
                :alt="episode.title"
                class="w-full h-full object-cover object-center transition-transform duration-700 ease-out group-hover/vid:scale-[1.03]"
              />
              <div class="absolute inset-0 bg-black/10 group-hover/vid:bg-black/20 transition-colors duration-300"></div>

              <!-- Centered Video Play/Pause Button -->
              <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <span
                  class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-white text-[#142608] flex items-center justify-center shadow-[0_12px_30px_rgba(0,0,0,0.34)] transition-transform duration-300 ease-out group-hover/vid:scale-110"
                >
                  <svg
                    v-if="!(activeIndex === idx && isPlaying)"
                    class="w-7 h-7 sm:w-8 sm:h-8 block"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                  >
                    <path d="M5.5 3.25v17.5L20 12 5.5 3.25z" />
                  </svg>
                  <svg
                    v-else
                    class="w-7 h-7 sm:w-8 sm:h-8 block"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                  >
                    <rect x="6" y="4.5" width="4.2" height="15" rx="1.2" />
                    <rect x="13.8" y="4.5" width="4.2" height="15" rx="1.2" />
                  </svg>
                </span>
              </div>
            </button>
          </article>
        </div>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 4: GEONUSA REELS STRIP (#video-reels)
         Matched to Section 3 white card + contained 9:16 video card with shadow
         =================================================================== -->
    <section id="video-reels" class="pt-6 sm:pt-10 pb-20 sm:pb-24 bg-[#F9FBF6] px-4 sm:px-6 lg:px-8 overflow-x-clip">
      <!-- Section Header Preserved in max-w-7xl Column -->
      <div class="max-w-7xl mx-auto">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-6 mb-8 sm:mb-10">
          <h2 class="font-display text-3xl sm:text-4xl lg:text-[44px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
            Video <span class="text-[#5C9A11]">reels</span>
          </h2>

          <p class="text-xs text-[#5A6B58] leading-relaxed max-w-sm">
            Pilih video vertikal di bawah untuk langsung memutar sorotan geosains dan cerita energi bersih Nusantara.
          </p>
        </div>
      </div>

      <!-- Expanded Horizontal Reels Track Showing 4 Full Cards on Desktop -->
      <div class="max-w-[1440px] mx-auto">
        <div class="relative">
          <div
            ref="reelsTrackRef"
            @scroll="updateReelsArrows"
            @pointerdown="onReelsPointerDown"
            @pointermove="onReelsPointerMove"
            @pointerup="onReelsPointerUp"
            @pointercancel="onReelsPointerUp"
            @pointerleave="onReelsPointerUp"
            class="reels-track flex items-stretch gap-5 overflow-x-auto scroll-smooth select-none pt-10 pb-20 -mt-10 -mb-20 px-4 -mx-4 sm:px-6 sm:-mx-6 lg:px-8 lg:-mx-8"
          >
            <button
              v-for="(reel, rIdx) in reels"
              :key="reel.id"
              type="button"
              @click="openReelModal(rIdx)"
              :aria-label="`Putar reels ${reel.title}`"
              class="group/reel relative w-[288px] sm:w-[304px] lg:w-[310px] xl:w-[calc((100%-124px)/4)] aspect-[5/7] shrink-0 rounded-[32px] sm:rounded-[34px] overflow-hidden bg-[#142608] text-left cursor-pointer shadow-[0_18px_36px_-10px_rgba(20,38,8,0.16),0_6px_14px_-4px_rgba(20,38,8,0.07)]"
            >
              <!-- Full-Bleed Portrait Photo -->
              <img
                :src="reel.coverImage"
                :alt="reel.title"
                draggable="false"
                class="w-full h-full object-cover object-center transition-transform duration-700 ease-out group-hover/reel:scale-[1.03]"
              />

              <!-- Progressive Frosted Blur Melt at Bottom Edge -->
              <div class="reel-bottom-blur absolute inset-x-0 bottom-0 h-[38%] backdrop-blur-xl pointer-events-none"></div>
              <div class="absolute inset-x-0 bottom-0 h-[38%] bg-gradient-to-t from-[#243616]/85 via-[#2E451B]/40 to-transparent pointer-events-none"></div>

              <!-- Bottom-Left Stack: Large Title Above Compact Play Button -->
              <div class="absolute inset-x-0 bottom-0 p-5 sm:p-6 flex flex-col items-start gap-2.5">
                <h3 class="font-display text-xl sm:text-[22px] font-bold text-white leading-[1.18] tracking-tight line-clamp-2 drop-shadow-[0_2px_10px_rgba(0,0,0,0.35)]">
                  {{ reel.title }}
                </h3>

                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white group-hover/reel:bg-[#C9F330] text-[#111C10] text-[11px] font-semibold shadow-[0_6px_18px_rgba(0,0,0,0.22)] transition-colors duration-200 shrink-0 whitespace-nowrap">
                  <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M5.5 3.25v17.5L20 12 5.5 3.25z" />
                  </svg>
                  <span>Putar Reels</span>
                </span>
              </div>
            </button>
          </div>

          <!-- Left Scroll Arrow -->
          <button
            v-if="canScrollReelsLeft"
            type="button"
            @click="scrollReelsBy(-1)"
            aria-label="Geser reels ke kiri"
            class="hidden sm:flex absolute left-2 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white/95 hover:bg-[#C9F330] text-[#142608] border border-[#142608]/10 shadow-[0_10px_28px_rgba(20,38,8,0.18)] items-center justify-center cursor-pointer transition-all"
          >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </button>

          <!-- Right Scroll Arrow -->
          <button
            v-if="canScrollReelsRight"
            type="button"
            @click="scrollReelsBy(1)"
            aria-label="Geser reels ke kanan"
            class="hidden sm:flex absolute right-2 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white/95 hover:bg-[#C9F330] text-[#142608] border border-[#142608]/10 shadow-[0_10px_28px_rgba(20,38,8,0.18)] items-center justify-center cursor-pointer transition-all"
          >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>
      </div>
    </section>

    <!-- ===================================================================
         SECTION 5: EDITORIAL QUOTE STATEMENT BAND
         Matched to centered italic quote reference
         =================================================================== -->
    <section class="py-14 sm:py-20 bg-[#EBF4E1] px-4 sm:px-6 lg:px-8">
      <figure class="max-w-4xl mx-auto text-center">
        <blockquote class="font-display italic font-bold text-[#142608] text-2xl sm:text-3xl lg:text-[42px] tracking-[-0.025em] leading-[1.2]">
          &ldquo;Dekatkan potensi pada pemiliknya&rdquo;
        </blockquote>
        <figcaption class="mt-4 sm:mt-5 text-[11px] sm:text-xs font-semibold uppercase tracking-[0.22em] text-[#4E614B]">
          &mdash; GEONUSA INSTITUTE
        </figcaption>
      </figure>
    </section>

    <!-- Pure 9:16 Reels Media Player Modal (Video Only Inside Card) -->
    <div
      v-if="activeReelIndex !== null && reels[activeReelIndex]"
      class="fixed inset-0 z-50 bg-[#0B1208]/90 backdrop-blur-md flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
      :aria-label="reels[activeReelIndex].title"
      @click.self="closeReelModal"
    >
      <div class="relative flex flex-col items-center gap-3 w-full max-w-[440px]">
        <!-- Top-Right Close Button Outside the Video Card -->
        <div class="w-full max-w-[330px] flex justify-end">
          <button
            type="button"
            @click="closeReelModal"
            aria-label="Tutup pemutar reels"
            class="w-9 h-9 rounded-full bg-white/15 hover:bg-white hover:text-[#142608] text-white flex items-center justify-center transition-colors cursor-pointer"
          >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="relative flex items-center gap-3 sm:gap-5 w-full justify-center">
          <!-- Prev Reel Outside Card -->
          <button
            type="button"
            @click="stepReelModal(-1)"
            aria-label="Reel sebelumnya"
            class="hidden sm:flex w-10 h-10 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#142608] items-center justify-center transition-colors cursor-pointer shrink-0"
          >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </button>

          <!-- Pure 9:16 Video Card: Media Player Only -->
          <div class="relative w-full max-w-[330px] aspect-[9/16] rounded-[26px] overflow-hidden bg-black shadow-[0_28px_70px_rgba(0,0,0,0.65)] ring-1 ring-white/15">
            <iframe
              v-if="reels[activeReelIndex].embedUrl"
              :src="reels[activeReelIndex].embedUrl"
              :title="reels[activeReelIndex].title"
              class="w-full h-full border-0"
              allow="autoplay; encrypted-media; picture-in-picture"
              allowfullscreen
            ></iframe>

            <video
              v-else-if="reels[activeReelIndex].videoUrl"
              :src="reels[activeReelIndex].videoUrl"
              :poster="reels[activeReelIndex].coverImage"
              class="w-full h-full object-cover"
              controls
              autoplay
              playsinline
              loop
            ></video>

            <button
              v-else
              type="button"
              @click="toggleReelPlay"
              aria-label="Putar atau jeda video"
              class="relative w-full h-full block cursor-pointer"
            >
              <img
                :src="reels[activeReelIndex].coverImage"
                :alt="reels[activeReelIndex].title"
                class="w-full h-full object-cover object-center"
              />

              <!-- Only Shows Subtle Play Icon While Paused -->
              <span
                v-if="!reelIsPlaying"
                class="absolute inset-0 flex items-center justify-center bg-black/20"
              >
                <span class="w-14 h-14 rounded-full bg-white/90 text-[#142608] flex items-center justify-center shadow-xl">
                  <svg class="w-7 h-7 block" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M5.5 3.25v17.5L20 12 5.5 3.25z" />
                  </svg>
                </span>
              </span>

              <!-- Ultra-Thin Player Progress Scrubber at Very Bottom Edge -->
              <div class="absolute inset-x-0 bottom-0 h-1 bg-white/25">
                <div
                  class="h-full bg-[#C9F330] transition-all duration-300"
                  :style="{
                    width: `${Math.min(100, (reelElapsed / (reels[activeReelIndex].durationSeconds || 1)) * 100)}%`,
                  }"
                ></div>
              </div>
            </button>
          </div>

          <!-- Next Reel Outside Card -->
          <button
            type="button"
            @click="stepReelModal(1)"
            aria-label="Reel berikutnya"
            class="hidden sm:flex w-10 h-10 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#142608] items-center justify-center transition-colors cursor-pointer shrink-0"
          >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>

        <!-- Mobile Prev/Next Controls Outside Below Video Card -->
        <div class="flex sm:hidden items-center justify-between w-full max-w-[330px] pt-1">
          <button
            type="button"
            @click="stepReelModal(-1)"
            class="px-4 py-1.5 rounded-full bg-white/15 text-white text-xs font-semibold cursor-pointer"
          >
            &lsaquo; Sebelumnya
          </button>
          <button
            type="button"
            @click="stepReelModal(1)"
            class="px-4 py-1.5 rounded-full bg-[#C9F330] text-[#142608] text-xs font-bold cursor-pointer"
          >
            Berikutnya &rsaquo;
          </button>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

<style scoped>
.reels-track {
  scrollbar-width: none;
  -ms-overflow-style: none;
}
.reels-track::-webkit-scrollbar {
  display: none;
}
.reel-bottom-blur {
  -webkit-mask-image: linear-gradient(to top, rgba(0, 0, 0, 1) 42%, rgba(0, 0, 0, 0.65) 72%, rgba(0, 0, 0, 0) 100%);
  mask-image: linear-gradient(to top, rgba(0, 0, 0, 1) 42%, rgba(0, 0, 0, 0.65) 72%, rgba(0, 0, 0, 0) 100%);
}
</style>
