<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'

const props = defineProps<{
  expeditions: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  stats: {
    total_expeditions: number
    total_stops: number
    islands_explored: number
  }
  filters: {
    search?: string
    island?: string
    status?: string
  }
}>()

const search = ref(props.filters.search || '')
const island = ref(props.filters.island || '')
const status = ref(props.filters.status || '')

const statusLabels: Record<string, string> = {
  completed: 'Selesai',
  ongoing: 'Sedang Berlangsung',
  planned: 'Direncanakan',
}

const statusColors: Record<string, string> = {
  completed: 'bg-gn-soft text-gn-deep-forest',
  ongoing: 'bg-blue-50 text-blue-700',
  planned: 'bg-amber-50 text-amber-700',
}

const applyFilters = () => {
  router.get(
    '/expedition',
    {
      search: search.value || undefined,
      island: island.value || undefined,
      status: status.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch([island, status], applyFilters)

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>

<template>
  <Head title="Ekspedisi Panas Bumi Nusantara — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Dokumentasi Lapangan & Catatan Ilmiah
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          Ekspedisi Panas Bumi Nusantara
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Eksplorasi lapangan lintas pulau oleh tim GEONUSA Institute — mendokumentasikan manifestasi hidrotermal,
          mengukur parameter geokimia, dan merekam interaksi masyarakat lokal dengan ekosistem panas bumi.
        </p>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8">
        <GNStatCard label="Total Ekspedisi" :value="stats.total_expeditions" unit="ekspedisi" />
        <GNStatCard label="Titik Observasi" :value="stats.total_stops" unit="lokasi" />
        <GNStatCard label="Pulau Dijelajahi" :value="stats.islands_explored" unit="pulau" />
      </div>

      <!-- Filters -->
      <div class="p-4 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari ekspedisi, tema, provinsi..."
            class="w-full rounded-full bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330]"
          />
          <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="island" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
          <option value="">Semua Pulau</option>
          <option value="Jawa">Jawa</option>
          <option value="Sumatera">Sumatera</option>
          <option value="Sulawesi">Sulawesi</option>
          <option value="Bali">Bali</option>
          <option value="Nusa Tenggara">Nusa Tenggara</option>
        </select>

        <select v-model="status" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
          <option value="">Semua Status</option>
          <option value="completed">Selesai</option>
          <option value="ongoing">Sedang Berlangsung</option>
          <option value="planned">Direncanakan</option>
        </select>
      </div>

      <!-- Expedition Cards -->
      <div v-if="expeditions.data.length > 0" class="space-y-6">
        <GNCard v-for="exp in expeditions.data" :key="exp.id" hoverable>
          <div class="flex flex-col md:flex-row gap-6">
            <!-- Left: Content -->
            <div class="flex-1 space-y-3">
              <div class="flex flex-wrap items-center gap-2">
                <span :class="['text-2xs font-semibold uppercase px-2.5 py-0.5 rounded-full', statusColors[exp.status] || 'bg-[#EFF3EA] text-[#5A6B58]']">
                  {{ statusLabels[exp.status] || exp.status }}
                </span>
                <span class="text-2xs text-[#8A998E] font-mono">
                  {{ exp.province }}, {{ exp.island }}
                </span>
              </div>

              <h3 class="text-lg font-bold text-[#111C10] leading-snug">
                <Link :href="'/expedition/' + exp.slug" class="hover:text-[#5C9A11] transition-colors">
                  {{ exp.title }}
                </Link>
              </h3>

              <p class="text-xs italic text-[#5C9A11] font-medium">
                "{{ exp.theme }}"
              </p>

              <p class="text-sm text-[#5A6B58] leading-relaxed line-clamp-3">
                {{ exp.summary }}
              </p>

              <!-- Metadata -->
              <div class="flex flex-wrap items-center gap-4 text-2xs text-[#8A998E] pt-1">
                <span class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  {{ formatDate(exp.start_date) }} — {{ formatDate(exp.end_date) }}
                </span>
                <span v-if="exp.stops" class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  </svg>
                  {{ exp.stops.length }} titik observasi
                </span>
                <span v-if="exp.wkp" class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                  </svg>
                  WKP: {{ exp.wkp.name }}
                </span>
              </div>
            </div>

            <!-- Right: Action -->
            <div class="flex flex-col items-end justify-between shrink-0">
              <div v-if="exp.participants" class="text-right">
                <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Tim Ekspedisi</p>
                <p class="text-2xs text-[#5A6B58]">{{ exp.participants.length }} anggota</p>
              </div>
              <Link :href="'/expedition/' + exp.slug" class="text-xs font-semibold text-[#5C9A11] hover:underline mt-4">
                Lihat Catatan Lapangan →
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Belum Ada Ekspedisi"
        description="Data ekspedisi lapangan GEONUSA belum tersedia untuk filter yang dipilih."
      />
    </div>
  </PublicLayout>
</template>
