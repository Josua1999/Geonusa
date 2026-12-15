<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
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
    search?: string
  }
}>()

const search = ref(props.filters.search || '')

const applyFilters = () => {
  router.get(
    '/admin/power-plants',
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
  <Head title="Manajemen PLTP — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      Power Plants (PLTP) Management
    </template>

    <div class="space-y-6">
      <!-- Search & Filters -->
      <div class="flex items-center justify-between gap-4">
        <div class="relative flex-1 max-w-sm">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama PLTP, turbin..."
            class="w-full rounded-lg border border-gn-border bg-white pl-8 pr-3 py-2 text-xs text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>

      <!-- Table -->
      <GNCard v-if="powerPlants.data.length > 0">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-gn-text-secondary uppercase border-b border-gn-border bg-gn-bg">
              <tr>
                <th class="py-2.5 px-3">Nama PLTP</th>
                <th class="py-2.5 px-3">Induk WKP & Operator</th>
                <th class="py-2.5 px-3">Teknologi Turbin</th>
                <th class="py-2.5 px-3 text-right">Kapasitas (MW)</th>
                <th class="py-2.5 px-3 text-center">Unit</th>
                <th class="py-2.5 px-3">Status</th>
                <th class="py-2.5 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="plant in powerPlants.data" :key="plant.id" class="hover:bg-gn-soft/20 transition-colors">
                <td class="py-2.5 px-3">
                  <div class="flex items-center gap-3">
                    <div class="w-14 h-9 rounded-lg overflow-hidden bg-gn-bg border border-gn-border shrink-0 flex items-center justify-center">
                      <img
                        v-if="plant.image_url"
                        :src="plant.image_url"
                        :alt="plant.name"
                        class="w-full h-full object-cover"
                        loading="lazy"
                      />
                      <span v-else class="text-[9px] text-gn-text-secondary">No Img</span>
                    </div>
                    <div>
                      <span class="font-bold text-gn-text block">{{ plant.name }}</span>
                      <span class="text-2xs font-mono text-gn-text-secondary">{{ plant.slug }}</span>
                    </div>
                  </div>
                </td>
                <td class="py-2.5 px-3">
                  <div v-if="plant.wkp" class="font-medium text-gn-text">{{ plant.wkp.name }}</div>
                  <div v-if="plant.operator" class="text-2xs text-gn-text-secondary">{{ plant.operator.name }}</div>
                </td>
                <td class="py-2.5 px-3 capitalize text-gn-text-secondary">
                  {{ plant.turbine_technology || 'Single Flash Steam' }}
                </td>
                <td class="py-2.5 px-3 text-right font-mono font-bold text-gn-deep-forest">
                  {{ plant.installed_capacity_mw }} MW
                </td>
                <td class="py-2.5 px-3 text-center font-mono">
                  {{ plant.units ? plant.units.length : 0 }}
                </td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded text-2xs font-semibold capitalize bg-gn-soft text-gn-deep-forest">
                    {{ plant.status }}
                  </span>
                </td>
                <td class="py-2.5 px-3 text-right space-x-3">
                  <Link :href="`/admin/media?search=${encodeURIComponent(plant.slug)}`" class="text-2xs font-semibold text-emerald-700 hover:underline">
                    Ganti Foto
                  </Link>
                  <Link :href="'/power-plants/' + plant.slug" class="text-2xs font-semibold text-gn-deep-forest hover:underline">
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
        title="Belum Ada Pembangkit Listrik"
        description="Data fasilitas PLTP belum tersedia atau tidak sesuai dengan kata kunci pencarian."
      />
    </div>
  </AdminLayout>
</template>
