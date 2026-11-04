<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  fields: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    search: string
    wkp: string
    type: string
  }
  wkps: { id: number; name: string }[]
  totalCount: number
}>()

const search = ref(props.filters.search)
const wkp = ref(props.filters.wkp)
const type = ref(props.filters.type)

const applyFilters = () => {
  router.get(
    '/fields',
    {
      search: search.value || undefined,
      wkp: wkp.value || undefined,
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

watch([wkp, type], applyFilters)
</script>

<template>
  <Head title="Field Explorer — Lapangan Panas Bumi Indonesia" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Eksplorasi Tingkat Tapak Lapangan
        </span>
        <h1 class="text-3xl font-extrabold tracking-tight text-gn-text">
          Geothermal Field Explorer
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          Katalog lapangan geotermal aktif, batas reservoar, dan sebaran klaster sumur bor di dalam Wilayah Kerja Panas Bumi.
        </p>
      </div>

      <!-- Filters -->
      <div class="p-4 bg-white border border-gn-border rounded-xl shadow-xs mb-8 flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama lapangan, kode..."
            class="w-full rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-2 text-gn-text placeholder-gn-text-secondary focus:outline-none"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="wkp" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="">Semua WKP Induk</option>
          <option v-for="w in wkps" :key="w.id" :value="w.id">{{ w.name }}</option>
        </select>

        <select v-model="type" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-gn-text">
          <option value="">Semua Tipe Geologi</option>
          <option value="volcanic">Volcanic System</option>
          <option value="non_volcanic">Non-Volcanic</option>
          <option value="hybrid">Hybrid System</option>
        </select>
      </div>

      <!-- Field Cards Grid -->
      <div v-if="fields.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <GNCard v-for="field in fields.data" :key="field.id" hoverable class="flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest font-semibold">
                {{ field.field_type }}
              </span>
              <span class="text-2xs font-mono text-gn-text-secondary">{{ field.code || 'FLD-' + field.id }}</span>
            </div>

            <h3 class="text-base font-bold text-gn-text mb-1">{{ field.name }}</h3>
            <p class="text-xs text-gn-text-secondary mb-3 flex items-center gap-1">
              <svg class="w-3.5 h-3.5 text-gn-deep-forest shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
              </svg>
              {{ field.wkp?.name }} ({{ field.wkp?.province }})
            </p>

            <p class="text-xs text-gn-text-secondary line-clamp-2 mb-4 leading-relaxed">
              {{ field.description || 'Lapangan panas bumi berentalpi tinggi.' }}
            </p>

            <div class="grid grid-cols-3 gap-2 py-2.5 border-y border-gn-border text-center text-xs mb-4">
              <div>
                <span class="text-2xs text-gn-text-secondary block">Sumur</span>
                <span class="font-bold text-gn-text">{{ field.wells_count || 0 }}</span>
              </div>
              <div>
                <span class="text-2xs text-gn-text-secondary block">Manifestasi</span>
                <span class="font-bold text-gn-text">{{ field.manifestations_count || 0 }}</span>
              </div>
              <div>
                <span class="text-2xs text-gn-text-secondary block">Luas</span>
                <span class="font-bold text-gn-text">{{ field.area_km2 ? field.area_km2 + ' km²' : '—' }}</span>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between pt-2">
            <span class="text-2xs text-gn-text-secondary font-mono">Status: {{ field.status || 'Active' }}</span>
            <Link :href="'/fields/' + field.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
              Buka Profil →
            </Link>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Tidak Ada Lapangan Panas Bumi Ditemukan"
        description="Tidak ada data geothermal field yang sesuai dengan filter pencarian ini."
      />
    </div>
  </PublicLayout>
</template>

