<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'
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
    search: string
    wkp: string
    well_type: string
    status: string
    min_temp: string
    sort: string
  }
  wkps: { id: number; name: string }[]
  wellTypes: { value: string; label: string }[]
  totalCount: number
  stats: {
    max_temp: number
    max_depth: number
    total_production: number
    total_exploration: number
  }
}>()

const search = ref(props.filters.search)
const wkp = ref(props.filters.wkp)
const well_type = ref(props.filters.well_type)
const status = ref(props.filters.status)
const min_temp = ref(props.filters.min_temp)
const sort = ref(props.filters.sort)

const applyFilters = () => {
  router.get(
    '/wells',
    {
      search: search.value || undefined,
      wkp: wkp.value || undefined,
      well_type: well_type.value || undefined,
      status: status.value || undefined,
      min_temp: min_temp.value || undefined,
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

watch([wkp, well_type, status, min_temp, sort], applyFilters)
</script>

<template>
  <Head title="Well Explorer — Pengeboran & Sumur Panas Bumi Indonesia" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Database Sumur Geothermal Nasional
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          Geothermal Well Explorer
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          Inventarisasi komprehensif sumur eksplorasi, delineasi, produksi, dan injeksi. Dilengkapi kedalaman akhir (TD), temperatur dasar sumur (°C), dan laju alir uap.
        </p>
      </div>

      <!-- Stat Highlight Cards -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <GNStatCard
          label="Suhu Reservoir Tertinggi"
          :value="stats.max_temp"
          unit="°C"
          provenance="Downhole PTS Log"
        />
        <GNStatCard
          label="Kedalaman Bor Terdalam"
          :value="stats.max_depth"
          unit="meter"
          provenance="Drilling Record"
        />
        <GNStatCard
          label="Sumur Produksi"
          :value="stats.total_production"
          subtext="Menyuplai turbin PLTP"
        />
        <GNStatCard
          label="Sumur Eksplorasi"
          :value="stats.total_exploration"
          subtext="Penemu sistem panas bumi"
        />
      </div>

      <!-- Filter Controls -->
      <div class="p-4 sm:p-5 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-8 space-y-3.5 text-xs">
        <div class="flex flex-col sm:flex-row gap-3">
          <div class="relative flex-1">
            <input
              v-model="search"
              type="text"
              placeholder="Cari kode sumur (misal: KMJ-11, DNG-01)..."
              class="w-full rounded-full bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330]"
            />
            <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <select v-model="sort" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="code_asc">Kode Sumur (A - Z)</option>
            <option value="temp_desc">Temperatur Tertinggi</option>
            <option value="depth_desc">Paling Dalam (m)</option>
            <option value="flow_desc">Laju Alir Tertinggi (tph)</option>
            <option value="newest">Baru Ditambahkan</option>
          </select>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-[#EFF3EA]">
          <div>
            <label class="block text-2xs font-semibold text-[#8A998E] mb-1">WILAYAH KERJA (WKP)</label>
            <select v-model="wkp" class="w-full rounded-xl bg-[#F9FBF6] px-3 py-2 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
              <option value="">Semua WKP</option>
              <option v-for="w in wkps" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </div>

          <div>
            <label class="block text-2xs font-semibold text-[#8A998E] mb-1">TIPE SUMUR</label>
            <select v-model="well_type" class="w-full rounded-xl bg-[#F9FBF6] px-3 py-2 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
              <option value="">Semua Tipe</option>
              <option v-for="wt in wellTypes" :key="wt.value" :value="wt.value">{{ wt.label }}</option>
            </select>
          </div>

          <div>
            <label class="block text-2xs font-semibold text-[#8A998E] mb-1">STATUS</label>
            <select v-model="status" class="w-full rounded-xl bg-[#F9FBF6] px-3 py-2 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
              <option value="">Semua Status</option>
              <option value="active">Active (Beroperasi)</option>
              <option value="inactive">Inactive</option>
              <option value="abandoned">Abandoned</option>
            </select>
          </div>

          <div>
            <label class="block text-2xs font-semibold text-[#8A998E] mb-1">MINIMAL TEMPERATUR</label>
            <select v-model="min_temp" class="w-full rounded-xl bg-[#F9FBF6] px-3 py-2 text-[#111C10] focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
              <option value="">Semua Temperatur</option>
              <option value="200">> 200°C (Entalpi Sedang-Tinggi)</option>
              <option value="250">> 250°C (Entalpi Tinggi)</option>
              <option value="300">> 300°C (Ultra High Temp)</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Wells Table -->
      <div v-if="wells.data.length > 0" class="bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] overflow-x-auto">
        <table class="min-w-full divide-y divide-[#EFF3EA] text-xs text-left">
          <thead class="bg-[#F9FBF6] text-[#8A998E] uppercase text-2xs font-semibold">
            <tr>
              <th class="px-6 py-3.5">Kode & Nama Sumur</th>
              <th class="px-6 py-3.5">Wilayah Kerja (WKP)</th>
              <th class="px-6 py-3.5">Fungsi Sumur</th>
              <th class="px-6 py-3.5 text-right">Kedalaman (m)</th>
              <th class="px-6 py-3.5 text-right">Temperatur (°C)</th>
              <th class="px-6 py-3.5 text-right">Laju Alir (tph)</th>
              <th class="px-6 py-3.5">Status</th>
              <th class="px-6 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#EFF3EA]">
            <tr v-for="well in wells.data" :key="well.id" class="hover:bg-[#FAFDF7] transition-colors">
              <td class="px-6 py-4">
                <span class="font-mono font-bold text-[#111C10] block">{{ well.code || 'WELL-' + well.id }}</span>
                <span class="text-2xs text-[#8A998E]">{{ well.name }}</span>
              </td>
              <td class="px-6 py-4">
                <Link :href="'/wkp/' + well.wkp?.slug" class="font-semibold text-[#5C9A11] hover:underline">
                  {{ well.wkp?.name }}
                </Link>
                <span class="text-2xs text-[#8A998E] block">{{ well.field?.name || well.wkp?.province }}</span>
              </td>
              <td class="px-6 py-4">
                <span class="text-2xs px-3 py-0.5 rounded-full font-medium" :class="well.well_type === 'production' ? 'bg-[#F4FCE3] text-[#3F6B0B]' : 'bg-[#EFFAD2] text-[#4D7C0F]'">
                  {{ well.well_type }}
                </span>
              </td>
              <td class="px-6 py-4 text-right font-medium text-[#111C10]">
                {{ well.depth_m ? well.depth_m + ' m' : '—' }}
              </td>
              <td class="px-6 py-4 text-right font-bold text-[#5C9A11]">
                {{ well.temperature_c ? well.temperature_c + ' °C' : '—' }}
              </td>
              <td class="px-6 py-4 text-right font-mono text-[#5A6B58]">
                {{ well.flow_rate_tph ? well.flow_rate_tph + ' tph' : '—' }}
              </td>
              <td class="px-6 py-4">
                <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-[#FAFDF7] text-[#5A6B58]">
                  {{ well.status || 'Active' }}
                </span>
              </td>
              <td class="px-6 py-4 text-right">
                <Link :href="'/wells/' + well.id" class="text-xs font-semibold text-[#5C9A11] hover:underline">
                  Detail →
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <GNEmptyState
        v-else
        title="Tidak Ada Sumur yang Sesuai"
        description="Tidak ditemukan data sumur pemboran geothermal yang sesuai kriteria filter saat ini."
      />

      <!-- Pagination -->
      <div v-if="wells.last_page > 1" class="mt-8 flex justify-center gap-1.5 text-xs">
        <Link
          v-for="link in wells.links"
          :key="link.label"
          :href="link.url || '#'"
          v-html="link.label"
          class="px-3.5 py-2 rounded-full transition-colors shadow-[0_2px_10px_rgba(20,38,8,0.03)]"
          :class="[
            link.active
              ? 'bg-[#C9F330] text-[#142608] font-bold'
              : link.url
              ? 'bg-white text-[#111C10] hover:bg-[#F4FCE3]'
              : 'bg-[#FAFDF7] text-[#8A998E] pointer-events-none'
          ]"
        />
      </div>
    </div>
  </PublicLayout>
</template>

