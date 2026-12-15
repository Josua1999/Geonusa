<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { resolveVerificationMeta, safeExternalUrl } from '@/utils/wkpVerification'

export interface TimelineEventItem {
  id: number | string
  event_year: number
  event_date?: string | null
  date_display: string
  title: string
  description: string
  phase: string
  event_status: 'completed' | 'ongoing' | 'planned' | string
  capacity_mw?: number | string | null
  photo_url?: string | null
  source_name?: string | null
  source_url?: string | null
  document_slug?: string | null
  verification_status?: string | null
}

const props = defineProps<{
  wkpName: string
  events: TimelineEventItem[]
}>()

const emit = defineEmits<{
  (e: 'jumpToDocument', slug: string): void
}>()

const phaseOptions = [
  { key: 'all', label: 'Semua Tahapan' },
  { key: 'survey', label: 'Survei Pendahuluan' },
  { key: 'exploration', label: 'Eksplorasi & Pengeboran' },
  { key: 'legal', label: 'Penetapan & Legalitas' },
  { key: 'field_development', label: 'Pengembangan Lapangan' },
  { key: 'infrastructure', label: 'Pembangunan Infrastruktur' },
  { key: 'commercial_operation', label: 'Operasi Komersial' },
  { key: 'expansion', label: 'Ekspansi & Lanjutan' },
]

const phaseLabels: Record<string, string> = Object.fromEntries(
  phaseOptions.map((o) => [o.key, o.label])
)

const activePhase = ref<string>('all')
const activeEventId = ref<number | string | null>(null)

const filteredEvents = computed(() => {
  if (activePhase.value === 'all') return props.events
  return props.events.filter((e) => e.phase === activePhase.value)
})

const availablePhases = computed(() => {
  const present = new Set(props.events.map((e) => e.phase))
  return phaseOptions.filter((o) => o.key === 'all' || present.has(o.key))
})

watch(
  filteredEvents,
  (list) => {
    if (list.length === 0) {
      activeEventId.value = null
      return
    }
    if (!list.some((item) => item.id === activeEventId.value)) {
      activeEventId.value = list[0].id
    }
  },
  { immediate: true }
)

const selectedIndex = computed(() =>
  filteredEvents.value.findIndex((item) => item.id === activeEventId.value)
)

const selectedEvent = computed<TimelineEventItem | null>(
  () => (selectedIndex.value >= 0 ? filteredEvents.value[selectedIndex.value] : filteredEvents.value[0]) || null
)

const stepEvent = (delta: number) => {
  if (filteredEvents.value.length === 0) return
  const curr = selectedIndex.value >= 0 ? selectedIndex.value : 0
  const next = (curr + delta + filteredEvents.value.length) % filteredEvents.value.length
  activeEventId.value = filteredEvents.value[next].id
}

const statusBadge = (status: string) => {
  if (status === 'ongoing') {
    return {
      label: 'Sedang Berlangsung',
      pill: 'bg-[#F4FCE3] text-[#4D7C0F] border border-[#82B82E]/50',
      node: 'bg-[#C9F330] ring-4 ring-[#C9F330]/35 border-2 border-[#142608]',
      dot: 'bg-[#C9F330]',
    }
  }
  if (status === 'planned') {
    return {
      label: 'Direncanakan',
      pill: 'bg-white text-[#6D827A] border border-dashed border-[#6D827A]/50',
      node: 'bg-white border-2 border-dashed border-[#6D827A]',
      dot: 'bg-[#6D827A]',
    }
  }
  return {
    label: 'Selesai',
    pill: 'bg-[#142608] text-[#C9F330]',
    node: 'bg-[#5C9A11] border-2 border-[#5C9A11]',
    dot: 'bg-[#5C9A11]',
  }
}
</script>

<template>
  <div v-if="events.length > 0" class="space-y-6">
    <!-- Controls + Horizontal Interactive Year Scrubber -->
    <div class="bg-white rounded-[26px] p-5 sm:p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-4">
      <div class="flex flex-wrap items-center gap-1.5">
        <button
          v-for="opt in availablePhases"
          :key="opt.key"
          type="button"
          @click="activePhase = opt.key"
          class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all duration-200 cursor-pointer"
          :class="activePhase === opt.key
            ? 'bg-[#C9F330] text-[#142608] shadow-xs'
            : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
        >
          {{ opt.label }}
        </button>
      </div>

      <div class="pt-3 border-t border-[#EFF3EA] space-y-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
          <button
            v-for="ev in filteredEvents"
            :key="`scrub-${ev.id}`"
            type="button"
            @click="activeEventId = ev.id"
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-mono font-semibold transition-all duration-200 cursor-pointer shrink-0"
            :class="selectedEvent?.id === ev.id
              ? 'bg-[#142608] text-[#C9F330] shadow-sm scale-[1.03]'
              : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#142608]'"
          >
            <span class="w-2 h-2 rounded-full shrink-0" :class="selectedEvent?.id === ev.id ? 'bg-[#C9F330]' : statusBadge(ev.event_status).dot"></span>
            <span>{{ ev.event_year }}</span>
          </button>
        </div>

        <div class="w-full h-1.5 rounded-full bg-[#EEF4EB] overflow-hidden">
          <div
            class="h-full rounded-full bg-gradient-to-r from-[#5C9A11] to-[#C9F330] transition-all duration-300"
            :style="{ width: `${filteredEvents.length ? Math.round(((selectedIndex + 1) / filteredEvents.length) * 100) : 0}%` }"
          ></div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] font-medium text-[#6D827A]">
          <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#5C9A11]"></span>
              <span>Selesai</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-[#C9F330] ring-2 ring-[#C9F330]/40 border border-[#142608]"></span>
              <span>Sedang Berlangsung</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-white border border-dashed border-[#6D827A]"></span>
              <span>Direncanakan</span>
            </span>
          </div>
          <span class="font-mono font-semibold text-[#5C9A11]">
            {{ selectedIndex + 1 }} / {{ filteredEvents.length }} Peristiwa
          </span>
        </div>
      </div>
    </div>

    <!-- Interactive Chronology Spine + Smooth Evidence Inspector -->
    <div
      tabindex="0"
      @keydown.left.prevent="stepEvent(-1)"
      @keydown.right.prevent="stepEvent(1)"
      class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch focus:outline-none"
    >
      <div class="lg:col-span-6 bg-white rounded-[26px] p-5 sm:p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] max-h-[620px] overflow-y-auto">
        <ol class="relative border-l-2 border-[#EEF4EB] ml-3 space-y-2.5">
          <li v-for="ev in filteredEvents" :key="ev.id" class="pl-6 relative">
            <span
              class="absolute -left-[7px] top-4 w-3 h-3 rounded-full transition-all duration-200"
              :class="statusBadge(ev.event_status).node"
            ></span>

            <button
              type="button"
              @click="activeEventId = ev.id"
              class="w-full text-left p-4 rounded-2xl transition-all duration-200 cursor-pointer"
              :class="selectedEvent?.id === ev.id
                ? 'bg-[#F4FCE3] shadow-xs ring-1 ring-[#82B82E]/35'
                : 'bg-[#F9FBF6]/70 hover:bg-[#F9FBF6]'"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-mono text-xs font-bold text-[#5C9A11]">
                  {{ ev.date_display }}
                </span>
                <div class="flex items-center gap-1.5">
                  <span
                    v-if="ev.capacity_mw"
                    class="px-2 py-0.5 rounded-full bg-white text-[11px] font-mono font-bold text-[#142608] shadow-2xs"
                  >
                    {{ Number(ev.capacity_mw) }} MW
                  </span>
                  <span
                    class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                    :class="statusBadge(ev.event_status).pill"
                  >
                    {{ statusBadge(ev.event_status).label }}
                  </span>
                </div>
              </div>

              <h3 class="text-sm font-semibold text-[#111C10] mt-1.5 leading-snug">
                {{ ev.title }}
              </h3>

              <p class="text-[11px] text-[#6D827A] mt-1">
                {{ phaseLabels[ev.phase] || ev.phase }}
              </p>
            </button>
          </li>
        </ol>
      </div>

      <div
        v-if="selectedEvent"
        class="lg:col-span-6 bg-white rounded-[26px] p-6 sm:p-7 shadow-[0_18px_46px_rgba(20,38,8,0.06)] flex flex-col justify-between gap-5"
      >
        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#EFF3EA]">
          <div class="flex flex-wrap items-center gap-2">
            <span class="font-mono text-xs font-bold px-3 py-1 rounded-full bg-[#142608] text-[#C9F330]">
              {{ selectedEvent.date_display }}
            </span>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#F4FCE3] text-[#4D7C0F]">
              {{ phaseLabels[selectedEvent.phase] || selectedEvent.phase }}
            </span>
          </div>

          <span
            class="px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wide border"
            :class="resolveVerificationMeta(selectedEvent.verification_status).badgeClass"
          >
            {{ resolveVerificationMeta(selectedEvent.verification_status).label }}
          </span>
        </div>

        <Transition
          mode="out-in"
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 translate-y-1.5"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div :key="selectedEvent.id" class="space-y-4">
            <h3 class="font-display text-xl sm:text-2xl font-bold text-[#111C10] tracking-tight leading-snug">
              {{ selectedEvent.title }}
            </h3>

            <div
              v-if="selectedEvent.capacity_mw"
              class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#F4FCE3] text-xs font-medium text-[#111C10]"
            >
              <span class="text-[#5A6B58]">Kapasitas Terkait:</span>
              <span class="font-mono font-bold text-[#4D7C0F]">{{ Number(selectedEvent.capacity_mw) }} MW</span>
            </div>

            <p class="text-sm text-[#4A5E56] leading-relaxed">
              {{ selectedEvent.description }}
            </p>

            <div
              v-if="selectedEvent.photo_url"
              class="rounded-2xl overflow-hidden aspect-[16/9] bg-[#142608] shadow-sm"
            >
              <img
                :src="selectedEvent.photo_url"
                :alt="selectedEvent.title"
                class="w-full h-full object-cover"
              />
            </div>

            <div class="pt-4 border-t border-[#EFF3EA] space-y-3 text-xs">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[#6D827A]">Sumber Primer:</span>
                <span class="font-semibold text-[#111C10] text-right">
                  {{ selectedEvent.source_name || 'Data belum tersedia' }}
                </span>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex flex-wrap items-center gap-2">
                  <a
                    v-if="safeExternalUrl(selectedEvent.source_url)"
                    :href="safeExternalUrl(selectedEvent.source_url)!"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] font-bold transition-colors"
                  >
                    <span>Buka Dokumen Sumber</span>
                    <span>&nearr;</span>
                  </a>

                  <button
                    v-if="selectedEvent.document_slug"
                    type="button"
                    @click="emit('jumpToDocument', selectedEvent.document_slug)"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#F4FCE3] text-[#4D7C0F] font-semibold hover:bg-[#C9F330]/40 cursor-pointer"
                  >
                    <span>Repositori &darr;</span>
                  </button>
                </div>

                <div v-if="filteredEvents.length > 1" class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="stepEvent(-1)"
                    aria-label="Peristiwa sebelumnya"
                    class="px-3.5 py-2 rounded-full bg-[#F9FBF6] hover:bg-[#F4FCE3] text-[#111C10] font-semibold transition-colors cursor-pointer"
                  >
                    &larr;
                  </button>
                  <button
                    type="button"
                    @click="stepEvent(1)"
                    aria-label="Peristiwa berikutnya"
                    class="px-3.5 py-2 rounded-full bg-[#F9FBF6] hover:bg-[#F4FCE3] text-[#111C10] font-semibold transition-colors cursor-pointer"
                  >
                    &rarr;
                  </button>
                </div>
              </div>
            </div>
          </div>
        </Transition>
      </div>
    </div>
  </div>

  <div v-else class="bg-white rounded-[26px] p-6 shadow-[0_12px_32px_rgba(20,38,8,0.04)] text-sm text-[#5A6B58]">
    Kronologi rinci untuk <strong class="text-[#111C10]">{{ wkpName }}</strong> belum terdokumentasi di basis data. Lihat Bagian 01 untuk status penetapan dan pengusahaan berjalan.
  </div>
</template>
