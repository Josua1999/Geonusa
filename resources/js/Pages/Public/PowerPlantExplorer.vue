<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  powerPlants: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    search: string
    type: string
    status: string
    sort: string
  }
  stats: {
    total_installed_mw: number
    total_plants: number
    total_units: number
  }
}>()

const search = ref(props.filters.search)
const type = ref(props.filters.type)
const status = ref(props.filters.status)
const sort = ref(props.filters.sort)

const applyFilters = () => {
  router.get(
    '/power-plants',
    {
      search: search.value || undefined,
      type: type.value || undefined,
      status: status.value || undefined,
      sort: sort.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch([type, status, sort], applyFilters)
</script>

<template>
  <Head title="Power Plant Explorer — Pembangkit Listrik Tenaga Panas Bumi (PLTP) Indonesia" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Infrastruktur Pembangkitan Listrik Geotermal
        </span>
        <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
          Power Plant (PLTP) Explorer
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          Katalog komprehensif fasilitas PLTP di Indonesia. Melacak kapasitas terpasang (MW), teknologi siklus uap/biner, tanggal operasi komersial (COD), dan operator unit generator.
        </p>
      </div>

      <!-- Stat Highlights -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <GNStatCard
          label="Total Kapasitas Terpasang Nasional"
          :value="stats.total_installed_mw"
          unit="MW"
          provenance="Ditjen EBTKE ESDM"
        />
        <GNStatCard
          label="Fasilitas PLTP Aktif"
          :value="stats.total_plants"
          unit="Kompleks PLTP"
        />
        <GNStatCard
          label="Total Unit Generator Terpasang"
          :value="stats.total_units"
          unit="Unit Turbin"
        />
      </div>

      <!-- Filter Bar -->
      <div class="p-4 bg-white border border-gn-border rounded-xl shadow-xs mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama PLTP, lokasi..."
            class="w-full rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-2 text-gn-text placeholder-gn-text-secondary focus:outline-none"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="type" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="">Semua Teknologi Turbin</option>
          <option value="single_flash">Single Flash</option>
          <option value="dry_steam">Dry Steam</option>
          <option value="combined_cycle">Combined Cycle (Flash + Binary)</option>
          <option value="binary">Binary Cycle (ORC)</option>
        </select>

        <select v-model="status" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="">Semua Status Operasi</option>
          <option value="operational">Operational</option>
          <option value="construction">Construction</option>
          <option value="planning">Planning</option>
        </select>

        <select v-model="sort" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="capacity_desc">Kapasitas MW (Tertinggi)</option>
          <option value="name_asc">Nama PLTP (A - Z)</option>
          <option value="newest_cod">Tahun COD Terbaru</option>
        </select>
      </div>

      <!-- Grid Cards -->
      <div v-if="powerPlants.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <GNCard v-for="pltp in powerPlants.data" :key="pltp.id" hoverable class="flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                {{ pltp.installed_capacity_mw }} MW
              </span>
              <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border">
                {{ pltp.type?.replace(/_/g, ' ') || 'Flash' }}
              </span>
            </div>

            <h3 class="text-lg font-bold text-gn-text mb-1">{{ pltp.name }}</h3>
            <p class="text-xs text-gn-text-secondary mb-4 flex items-center gap-1.5">
              <svg class="w-3.5 h-3.5 text-gn-deep-forest shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
              </svg>
              {{ pltp.wkp?.name }} ({{ pltp.wkp?.province }})
            </p>

            <div class="p-3 rounded-lg bg-gn-bg border border-gn-border text-xs mb-4 space-y-1.5">
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Jumlah Generator:</span>
                <span class="font-bold text-gn-text">{{ pltp.units_count || 0 }} Unit</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Mulai Operasi (COD):</span>
                <span class="font-mono font-semibold text-gn-text">{{ pltp.commercial_operation_date || '—' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gn-text-secondary">Pengembang:</span>
                <span class="font-medium text-gn-text truncate max-w-[150px]">{{ pltp.developer?.name || '—' }}</span>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-gn-border">
            <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">
              {{ pltp.status }}
            </span>
            <Link :href="'/power-plants/' + pltp.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
              Rincian Unit →
            </Link>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Tidak Ada PLTP Ditemukan"
        description="Tidak ada fasilitas pembangkit yang memenuhi kriteria filter."
      />
    </div>
  </PublicLayout>
</template>

