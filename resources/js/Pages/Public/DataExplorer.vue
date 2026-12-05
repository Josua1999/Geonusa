<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  datasets: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    search: string
    category: string
    format: string
    access: string
    wkp: string
  }
  categories: string[]
  formats: string[]
  wkps: { id: number; name: string }[]
  totalCount: number
}>()

const search = ref(props.filters.search)
const category = ref(props.filters.category)
const format = ref(props.filters.format)
const access = ref(props.filters.access)
const wkp = ref(props.filters.wkp)

const applyFilters = () => {
  router.get(
    '/data',
    {
      search: search.value || undefined,
      category: category.value || undefined,
      format: format.value || undefined,
      access: access.value || undefined,
      wkp: wkp.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch([category, format, access, wkp], applyFilters)

const formatSize = (bytes: number) => {
  if (!bytes) return '—'
  if (bytes < 1024) return bytes + ' B'
  if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB'
  return (bytes / 1048576).toFixed(1) + ' MB'
}
</script>

<template>
  <Head title="Data Explorer — Repositori Terbuka Data Geotermal Indonesia" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header -->
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">
          Repositori Data Saintifik & Geospasial
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-gn-text">
          Geothermal Data Explorer
        </h1>
        <p class="text-sm text-gn-text-secondary mt-1 max-w-2xl">
          Eksplorasi dan unduh dataset terstruktur panas bumi Indonesia: polygon konsesi GeoJSON, profil geokimia fluida, tomografi geofisika, dan riwayat reservoir dengan tata kelola lisensi terbuka.
        </p>
      </div>

      <!-- Filter Controls -->
      <div class="p-4 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04)] mb-8 space-y-3 text-xs">
        <div class="flex flex-col sm:flex-row gap-3">
          <div class="relative flex-1">
            <input
              v-model="search"
              type="text"
              placeholder="Cari dataset, parameter, kata kunci..."
              class="w-full rounded-full bg-[#F9FBF6] pl-9 pr-4 py-2.5 text-[#111C10] placeholder-[#8A998E] focus:outline-none focus:ring-2 focus:ring-[#C9F330]"
            />
            <svg class="w-4 h-4 text-[#8A998E] absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <select v-model="category" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium capitalize focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="">Semua Kategori</option>
            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
          </select>

          <select v-model="format" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium uppercase focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="">Semua Format File</option>
            <option v-for="fmt in formats" :key="fmt" :value="fmt">{{ fmt }}</option>
          </select>

          <select v-model="access" class="rounded-full bg-[#F9FBF6] px-4 py-2.5 text-[#111C10] font-medium focus:outline-none focus:ring-2 focus:ring-[#C9F330]">
            <option value="">Semua Hak Akses</option>
            <option value="public">Public (Terbuka)</option>
            <option value="registered">Registered (Butuh Akun)</option>
            <option value="researcher">Researcher (Peneliti)</option>
            <option value="restricted">Restricted</option>
          </select>
        </div>
      </div>

      <!-- Dataset Cards Grid -->
      <div v-if="datasets.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <GNCard v-for="ds in datasets.data" :key="ds.id" hoverable class="flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-2">
                <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-[#C9F330] text-[#142608] font-bold">
                  {{ ds.format }}
                </span>
                <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B]">
                  {{ ds.type }}
                </span>
                <span class="text-2xs font-mono text-[#8A998E]">
                  {{ ds.version || 'v1.0' }}
                </span>
              </div>

              <span
                class="text-2xs font-mono px-2.5 py-0.5 rounded-full"
                :class="ds.access_level === 'public' ? 'bg-[#F4FCE3] text-[#3F6B0B]' : 'bg-[#EFF3EA] text-[#5A6B58]'"
              >
                {{ ds.access_level?.toUpperCase() }}
              </span>
            </div>

            <h3 class="text-base font-bold text-[#111C10] mb-2 leading-snug">
              {{ ds.name }}
            </h3>

            <p class="text-xs text-[#5A6B58] leading-relaxed line-clamp-2 mb-4">
              {{ ds.description }}
            </p>

            <div class="p-3.5 rounded-2xl bg-[#F9FBF6] text-2xs space-y-1 mb-4">
              <div class="flex justify-between" v-if="ds.wkp">
                <span class="text-[#5A6B58]">Terkait WKP:</span>
                <span class="font-semibold text-[#111C10]">{{ ds.wkp.name }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#5A6B58]">Ukuran Data:</span>
                <span class="font-mono text-[#111C10]">{{ formatSize(ds.file_size_bytes) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#5A6B58]">Total Diunduh:</span>
                <span class="font-mono text-[#111C10]">{{ ds.download_count || 0 }} kali</span>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-[#EFF3EA]">
            <Link :href="'/data/' + ds.slug" class="text-xs font-semibold text-[#5C9A11] hover:underline">
              Lihat Metadata & Skema →
            </Link>

            <a
              :href="'/data/' + ds.id + '/download'"
              class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-full bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] transition-colors shadow-2xs"
            >
              <svg class="w-3.5 h-3.5 text-[#142608]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
              </svg>
              Unduh Data
            </a>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Tidak Ada Dataset Ditemukan"
        description="Dataset yang memenuhi parameter filter Anda belum tersedia."
      />
    </div>
  </PublicLayout>
</template>
