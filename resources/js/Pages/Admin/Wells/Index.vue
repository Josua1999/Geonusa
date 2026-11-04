<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  wells: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    search?: string
    type?: string
  }
}>()

const search = ref(props.filters.search || '')
const type = ref(props.filters.type || '')

const applyFilters = () => {
  router.get(
    '/admin/wells',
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
  <Head title="Manajemen Sumur Panas Bumi — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      Deep Wells Management
    </template>

    <div class="space-y-6">
      <!-- Search & Filters -->
      <div class="flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px] max-w-sm">
          <input
            v-model="search"
            type="text"
            placeholder="Cari kode sumur, wellpad..."
            class="w-full rounded-lg border border-gn-border bg-white pl-8 pr-3 py-2 text-xs text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="type" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-xs text-gn-text">
          <option value="">Semua Tipe Sumur</option>
          <option value="production">Produksi</option>
          <option value="injection">Injeksi</option>
          <option value="exploration">Eksplorasi</option>
          <option value="monitoring">Monitoring</option>
        </select>
      </div>

      <!-- Table -->
      <GNCard v-if="wells.data.length > 0">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-gn-text-secondary uppercase border-b border-gn-border bg-gn-bg">
              <tr>
                <th class="py-2.5 px-3">Kode Sumur</th>
                <th class="py-2.5 px-3">Induk WKP & Lapangan</th>
                <th class="py-2.5 px-3">Tipe Sumur</th>
                <th class="py-2.5 px-3 text-right">Kedalaman (m)</th>
                <th class="py-2.5 px-3 text-right">Maks Temp (°C)</th>
                <th class="py-2.5 px-3 text-right">Tekanan (bar)</th>
                <th class="py-2.5 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="well in wells.data" :key="well.id" class="hover:bg-gn-soft/20 transition-colors">
                <td class="py-2.5 px-3">
                  <span class="font-bold font-mono text-gn-deep-forest block">{{ well.code }}</span>
                  <span v-if="well.pad_name" class="text-2xs text-gn-text-secondary">Pad: {{ well.pad_name }}</span>
                </td>
                <td class="py-2.5 px-3">
                  <div v-if="well.wkp" class="font-medium text-gn-text">{{ well.wkp.name }}</div>
                  <div v-if="well.field" class="text-2xs text-gn-text-secondary">{{ well.field.name }}</div>
                </td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded text-2xs font-semibold capitalize bg-gn-soft text-gn-deep-forest">
                    {{ well.well_type?.value || well.well_type }}
                  </span>
                </td>
                <td class="py-2.5 px-3 text-right font-mono">{{ well.measured_depth_m ? `${well.measured_depth_m} m` : '-' }}</td>
                <td class="py-2.5 px-3 text-right font-mono font-bold text-rose-600">
                  {{ well.max_temperature_c ? `${well.max_temperature_c}°C` : '-' }}
                </td>
                <td class="py-2.5 px-3 text-right font-mono">
                  {{ well.max_pressure_bar ? `${well.max_pressure_bar} bar` : '-' }}
                </td>
                <td class="py-2.5 px-3 text-right">
                  <Link :href="'/wells/' + well.id" class="text-2xs font-semibold text-gn-deep-forest hover:underline">
                    Lihat PTS →
                  </Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </GNCard>

      <GNEmptyState
        v-else
        title="Belum Ada Sumur Geotermal"
        description="Data sumur geotermal belum tersedia atau tidak sesuai dengan kata kunci pencarian."
      />
    </div>
  </AdminLayout>
</template>
