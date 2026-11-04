<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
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
    search?: string
  }
}>()

const search = ref(props.filters.search || '')

const applyFilters = () => {
  router.get(
    '/admin/datasets',
    { search: search.value || undefined },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})
</script>

<template>
  <Head title="Manajemen Dataset — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      Geospatial Datasets Management
    </template>

    <div class="space-y-6">
      <!-- Search & Filters -->
      <div class="flex items-center justify-between gap-4">
        <div class="relative flex-1 max-w-sm">
          <input
            v-model="search"
            type="text"
            placeholder="Cari dataset, format..."
            class="w-full rounded-lg border border-gn-border bg-white pl-8 pr-3 py-2 text-xs text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>

      <!-- Table -->
      <GNCard v-if="datasets.data.length > 0">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-gn-text-secondary uppercase border-b border-gn-border bg-gn-bg">
              <tr>
                <th class="py-2.5 px-3">Nama Dataset</th>
                <th class="py-2.5 px-3">Induk WKP & Sumber</th>
                <th class="py-2.5 px-3">Format</th>
                <th class="py-2.5 px-3">Akses</th>
                <th class="py-2.5 px-3 text-right">Ukuran</th>
                <th class="py-2.5 px-3 text-center">Unduhan</th>
                <th class="py-2.5 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="ds in datasets.data" :key="ds.id" class="hover:bg-gn-soft/20 transition-colors">
                <td class="py-2.5 px-3">
                  <span class="font-bold text-gn-text block">{{ ds.name }}</span>
                  <span class="text-2xs text-gn-text-secondary line-clamp-1">{{ ds.description }}</span>
                </td>
                <td class="py-2.5 px-3">
                  <div v-if="ds.wkp" class="font-medium text-gn-text">{{ ds.wkp.name }}</div>
                  <div v-if="ds.data_source" class="text-2xs text-gn-text-secondary">{{ ds.data_source.name }}</div>
                </td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded text-2xs font-mono uppercase bg-gn-bg text-gn-text-secondary border border-gn-border">
                    {{ ds.file_format }}
                  </span>
                </td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded text-2xs font-semibold capitalize bg-gn-soft text-gn-deep-forest">
                    {{ ds.access_level?.value || ds.access_level }}
                  </span>
                </td>
                <td class="py-2.5 px-3 text-right font-mono">{{ ds.file_size_bytes ? `${Math.round(ds.file_size_bytes / 1024)} KB` : '-' }}</td>
                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ ds.download_count || 0 }}</td>
                <td class="py-2.5 px-3 text-right">
                  <Link :href="'/data/' + ds.slug" class="text-2xs font-semibold text-gn-deep-forest hover:underline">
                    Lihat Publik →
                  </Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </GNCard>

      <GNEmptyState
        v-else
        title="Belum Ada Dataset Geospasial"
        description="Dataset geospasial belum tersedia atau tidak sesuai dengan kata kunci pencarian."
      />
    </div>
  </AdminLayout>
</template>
