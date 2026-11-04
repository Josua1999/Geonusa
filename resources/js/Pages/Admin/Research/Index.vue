<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  publications: {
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
    '/admin/research',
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
  <Head title="Manajemen Riset Ilmiah — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      Scientific Research Management
    </template>

    <div class="space-y-6">
      <!-- Search & Filters -->
      <div class="flex items-center justify-between gap-4">
        <div class="relative flex-1 max-w-sm">
          <input
            v-model="search"
            type="text"
            placeholder="Cari judul paper, DOI..."
            class="w-full rounded-lg border border-gn-border bg-white pl-8 pr-3 py-2 text-xs text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>

      <!-- Table -->
      <GNCard v-if="publications.data.length > 0">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-gn-text-secondary uppercase border-b border-gn-border bg-gn-bg">
              <tr>
                <th class="py-2.5 px-3">Judul Publikasi & DOI</th>
                <th class="py-2.5 px-3">Jurnal / Prosiding</th>
                <th class="py-2.5 px-3">Induk WKP</th>
                <th class="py-2.5 px-3">Tanggal</th>
                <th class="py-2.5 px-3 text-center">Sitasi</th>
                <th class="py-2.5 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="pub in publications.data" :key="pub.id" class="hover:bg-gn-soft/20 transition-colors">
                <td class="py-2.5 px-3 max-w-md">
                  <span class="font-bold text-gn-text block">{{ pub.title }}</span>
                  <span v-if="pub.doi" class="text-2xs font-mono text-gn-deep-forest">DOI: {{ pub.doi }}</span>
                </td>
                <td class="py-2.5 px-3">
                  <div class="font-medium text-gn-text">{{ pub.journal || '-' }}</div>
                  <div class="text-2xs text-gn-text-secondary">{{ pub.publisher || '' }}</div>
                </td>
                <td class="py-2.5 px-3">
                  <Link v-if="pub.wkp" :href="'/wkp/' + pub.wkp.slug" class="text-gn-deep-forest hover:underline font-medium">
                    {{ pub.wkp.name }}
                  </Link>
                  <span v-else class="text-gn-text-secondary">Umum</span>
                </td>
                <td class="py-2.5 px-3 text-2xs text-gn-text-secondary">
                  {{ pub.publication_date }}
                </td>
                <td class="py-2.5 px-3 text-center font-mono font-bold text-gn-deep-forest">
                  {{ pub.citation_count || 0 }}
                </td>
                <td class="py-2.5 px-3 text-right">
                  <Link :href="'/research/' + pub.slug" class="text-2xs font-semibold text-gn-deep-forest hover:underline">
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
        title="Belum Ada Publikasi Riset"
        description="Data publikasi riset belum tersedia atau tidak sesuai dengan kata kunci pencarian."
      />
    </div>
  </AdminLayout>
</template>
