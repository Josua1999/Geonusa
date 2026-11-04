<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'

const props = defineProps<{
  organizations: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  stats: {
    total_organizations: number
    academic_count: number
    developer_operator_count: number
    ngo_count: number
  }
  filters: {
    search?: string
    type?: string
  }
}>()

const search = ref(props.filters.search || '')
const type = ref(props.filters.type || '')

const typeLabels: Record<string, string> = {
  institute: 'Institut',
  academic: 'Akademik',
  developer: 'Pengembang',
  operator: 'Operator',
  ngo: 'Asosiasi / NGO',
  government: 'Pemerintah',
}

const typeColors: Record<string, string> = {
  institute: 'bg-gn-soft text-gn-deep-forest',
  academic: 'bg-blue-50 text-blue-700',
  developer: 'bg-amber-50 text-amber-700',
  operator: 'bg-indigo-50 text-indigo-700',
  ngo: 'bg-purple-50 text-purple-700',
  government: 'bg-rose-50 text-rose-700',
}

const applyFilters = () => {
  router.get(
    '/organizations',
    {
      search: search.value || undefined,
      type: type.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch(type, applyFilters)
</script>

<template>
  <Head title="Organisasi Ekosistem Panas Bumi — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Direktori Ekosistem
        </span>
        <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
          Organisasi Panas Bumi Indonesia
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Direktori institusi pemerintah, akademik, pengembang industri, dan organisasi profesional
          yang berkontribusi dalam ekosistem panas bumi nusantara.
        </p>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <GNStatCard label="Total Organisasi" :value="stats.total_organizations" unit="organisasi" />
        <GNStatCard label="Akademik" :value="stats.academic_count" unit="institusi" />
        <GNStatCard label="Pengembang & Operator" :value="stats.developer_operator_count" />
        <GNStatCard label="Asosiasi / NGO" :value="stats.ngo_count" />
      </div>

      <!-- Filters -->
      <div class="p-4 bg-white border border-gn-border rounded-xl shadow-xs mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari organisasi, universitas, perusahaan..."
            class="w-full rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-2 text-gn-text placeholder-gn-text-secondary focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="type" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="">Semua Tipe</option>
          <option value="institute">Institut</option>
          <option value="academic">Akademik</option>
          <option value="developer">Pengembang</option>
          <option value="operator">Operator</option>
          <option value="ngo">Asosiasi / NGO</option>
          <option value="government">Pemerintah</option>
        </select>
      </div>

      <!-- Organization Grid -->
      <div v-if="organizations.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <GNCard v-for="org in organizations.data" :key="org.id" hoverable>
          <div class="flex flex-col h-full justify-between">
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <span :class="['text-2xs font-semibold uppercase px-2 py-0.5 rounded', typeColors[org.type] || 'bg-gray-50 text-gray-600']">
                  {{ typeLabels[org.type] || org.type }}
                </span>
              </div>

              <h3 class="text-sm font-bold text-gn-text leading-snug">
                <Link :href="'/organizations/' + org.slug" class="hover:text-gn-deep-forest transition-colors">
                  {{ org.name }}
                </Link>
              </h3>

              <p class="text-xs text-gn-text-secondary leading-relaxed line-clamp-3">
                {{ org.description }}
              </p>
            </div>

            <div class="flex items-center justify-between mt-4 pt-3 border-t border-gn-border text-2xs text-gn-text-secondary">
              <div class="flex items-center gap-3">
                <span v-if="org.researchers_count > 0" class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                  {{ org.researchers_count }} peneliti
                </span>
                <span v-if="org.wkps_operated_count + org.wkps_developed_count > 0" class="flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                  </svg>
                  {{ org.wkps_operated_count + org.wkps_developed_count }} WKP
                </span>
              </div>

              <Link :href="'/organizations/' + org.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                Profil →
              </Link>
            </div>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Belum Ada Organisasi"
        description="Data organisasi ekosistem panas bumi belum tersedia untuk filter yang dipilih."
      />
    </div>
  </PublicLayout>
</template>

