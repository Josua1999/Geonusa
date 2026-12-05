<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'

const props = defineProps<{
  projects: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  stats: {
    total_projects: number
    active_projects: number
    total_investment_usd: number
  }
  filters: {
    search?: string
    type?: string
    status?: string
  }
}>()

const search = ref(props.filters.search || '')
const type = ref(props.filters.type || '')
const status = ref(props.filters.status || '')

const typeLabels: Record<string, string> = {
  exploration: 'Eksplorasi',
  development: 'Pengembangan',
  expansion: 'Ekspansi',
  rehabilitation: 'Rehabilitasi',
}

const statusLabels: Record<string, string> = {
  planned: 'Direncanakan',
  active: 'Aktif',
  completed: 'Selesai',
  cancelled: 'Dibatalkan',
  suspended: 'Ditangguhkan',
}

const statusColors: Record<string, string> = {
  planned: 'bg-amber-50 text-amber-700',
  active: 'bg-gn-soft text-gn-deep-forest',
  completed: 'bg-blue-50 text-blue-700',
  cancelled: 'bg-rose-50 text-rose-700',
  suspended: 'bg-gray-100 text-gray-600',
}

const formatCurrency = (amount: number) => {
  if (!amount) return '-'
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
  }).format(amount)
}

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { month: 'short', year: 'numeric' })
}

const applyFilters = () => {
  router.get(
    '/projects',
    {
      search: search.value || undefined,
      type: type.value || undefined,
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

watch([type, status], applyFilters)
</script>

<template>
  <Head title="Proyek Pengembangan Panas Bumi — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Pipeline Proyek & Investasi
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          Proyek Pengembangan Panas Bumi
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Daftar proyek eksplorasi, pengembangan, dan ekspansi pembangkit listrik tenaga panas bumi di Indonesia
          beserta estimasi investasi dan tahapan pembangunan.
        </p>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8">
        <GNStatCard label="Total Proyek" :value="stats.total_projects" unit="proyek" />
        <GNStatCard label="Proyek Aktif" :value="stats.active_projects" unit="proyek" />
        <GNStatCard
          label="Total Investasi"
          :value="formatCurrency(stats.total_investment_usd)"
          subtext="Estimasi anggaran kumulatif"
          provenance="Laporan Publikasi & Pengembang"
        />
      </div>

      <!-- Filters -->
      <div class="p-4 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari proyek, WKP, pengembang..."
            class="w-full rounded-full bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330]"
          />
          <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="type" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
          <option value="">Semua Tipe</option>
          <option value="exploration">Eksplorasi</option>
          <option value="development">Pengembangan</option>
          <option value="expansion">Ekspansi</option>
          <option value="rehabilitation">Rehabilitasi</option>
        </select>

        <select v-model="status" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
          <option value="">Semua Status</option>
          <option value="active">Aktif</option>
          <option value="planned">Direncanakan</option>
          <option value="completed">Selesai</option>
        </select>
      </div>

      <!-- Projects List -->
      <div v-if="projects.data.length > 0" class="space-y-4">
        <GNCard v-for="proj in projects.data" :key="proj.id" hoverable>
          <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
            <div class="flex-1 space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <span :class="['text-2xs font-semibold uppercase px-2.5 py-0.5 rounded-full', statusColors[proj.status] || 'bg-[#EFF3EA] text-[#5A6B58]']">
                  {{ statusLabels[proj.status] || proj.status }}
                </span>
                <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F]">
                  {{ typeLabels[proj.type] || proj.type }}
                </span>
              </div>

              <h3 class="text-base font-bold text-[#111C10] leading-snug">
                <Link :href="'/projects/' + proj.slug" class="hover:text-[#5C9A11] transition-colors">
                  {{ proj.name }}
                </Link>
              </h3>

              <p class="text-sm text-[#5A6B58] leading-relaxed line-clamp-2">
                {{ proj.description }}
              </p>

              <div class="flex flex-wrap items-center gap-4 text-2xs text-[#8A998E] pt-1">
                <span v-if="proj.wkp" class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  </svg>
                  {{ proj.wkp.name }}
                </span>
                <span class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  {{ formatDate(proj.start_date) }} — {{ formatDate(proj.end_date) }}
                </span>
              </div>
            </div>

            <div class="flex flex-col items-end justify-between shrink-0 self-stretch">
              <div class="text-right">
                <span class="text-lg font-bold text-[#5C9A11] block leading-none">
                  {{ formatCurrency(proj.budget_usd) }}
                </span>
                <span class="text-2xs text-[#8A998E] uppercase">Estimasi Investasi</span>
              </div>

              <Link :href="'/projects/' + proj.slug" class="text-xs font-semibold text-[#5C9A11] hover:underline mt-2">
                Detail Proyek →
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Belum Ada Proyek Tercatat"
        description="Data proyek pengembangan panas bumi Indonesia belum tersedia untuk filter yang dipilih."
      />
    </div>
  </PublicLayout>
</template>

