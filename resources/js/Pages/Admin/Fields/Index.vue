<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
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
    search?: string
  }
}>()

const search = ref(props.filters.search || '')

const applyFilters = () => {
  router.get(
    '/admin/fields',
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
  <Head title="Manajemen Lapangan Panas Bumi — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      Geothermal Fields Management
    </template>

    <div class="space-y-6">
      <!-- Search & Filters -->
      <div class="flex items-center justify-between gap-4">
        <div class="relative flex-1 max-w-sm">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama lapangan, kode..."
            class="w-full rounded-lg border border-gn-border bg-white pl-8 pr-3 py-2 text-xs text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>

      <!-- Table -->
      <GNCard v-if="fields.data.length > 0">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-gn-text-secondary uppercase border-b border-gn-border bg-gn-bg">
              <tr>
                <th class="py-2.5 px-3">Kode / Nama Lapangan</th>
                <th class="py-2.5 px-3">Induk WKP</th>
                <th class="py-2.5 px-3">Tipe / Status</th>
                <th class="py-2.5 px-3 text-right">Luas (km²)</th>
                <th class="py-2.5 px-3 text-center">Sumur</th>
                <th class="py-2.5 px-3 text-center">Manifestasi</th>
                <th class="py-2.5 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="field in fields.data" :key="field.id" class="hover:bg-gn-soft/20 transition-colors">
                <td class="py-2.5 px-3">
                  <span class="font-bold text-gn-text block">{{ field.name }}</span>
                  <span class="font-mono text-2xs text-gn-text-secondary">{{ field.code }}</span>
                </td>
                <td class="py-2.5 px-3">
                  <Link v-if="field.wkp" :href="'/wkp/' + field.wkp.slug" class="text-gn-deep-forest hover:underline font-medium">
                    {{ field.wkp.name }}
                  </Link>
                  <span v-else class="text-gn-text-secondary">-</span>
                </td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded text-2xs font-semibold capitalize bg-gn-soft text-gn-deep-forest">
                    {{ field.status }}
                  </span>
                </td>
                <td class="py-2.5 px-3 text-right font-mono">{{ field.area_km2 || '-' }}</td>
                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ field.wells_count }}</td>
                <td class="py-2.5 px-3 text-center font-mono">{{ field.manifestations_count }}</td>
                <td class="py-2.5 px-3 text-right">
                  <Link :href="'/fields/' + field.slug" class="text-2xs font-semibold text-gn-deep-forest hover:underline">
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
        title="Belum Ada Lapangan Geotermal"
        description="Data lapangan geotermal belum tersedia atau tidak sesuai dengan kata kunci pencarian."
      />
    </div>
  </AdminLayout>
</template>
