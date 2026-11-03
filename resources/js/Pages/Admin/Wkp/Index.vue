<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  wkps: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    search: string
    status: string
    verification: string
    published: string
  }
  statuses: { value: string; label: string }[]
  verificationStatuses: { value: string; label: string }[]
}>()

const search = ref(props.filters.search)
const status = ref(props.filters.status)
const verification = ref(props.filters.verification)
const published = ref(props.filters.published)

const applyFilters = () => {
  router.get(
    '/admin/wkp',
    {
      search: search.value || undefined,
      status: status.value || undefined,
      verification: verification.value || undefined,
      published: published.value || undefined,
    },
    { preserveState: true, replace: true }
  )
}

let timeout: any = null
watch(search, () => {
  clearTimeout(timeout)
  timeout = setTimeout(applyFilters, 350)
})

watch([status, verification, published], applyFilters)

const togglePublish = (wkp: any) => {
  if (confirm(`Ubah status publikasi WKP "${wkp.name}"?`)) {
    router.post(`/admin/wkp/${wkp.id}/toggle-publish`, {}, { preserveScroll: true })
  }
}

const deleteWkp = (wkp: any) => {
  if (confirm(`Yakin ingin menghapus WKP "${wkp.name}"? Data akan diarsipkan.`)) {
    router.delete(`/admin/wkp/${wkp.id}`, { preserveScroll: true })
  }
}
</script>

<template>
  <Head title="WKP Management — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      WKP Management (Wilayah Kerja Panas Bumi)
    </template>

    <div class="space-y-6">
      <!-- Action Toolbar -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
        <div>
          <p class="text-xs text-gn-text-secondary">
            Total <strong>{{ wkps.total }}</strong> entitas Wilayah Kerja Panas Bumi tercatat di database.
          </p>
        </div>

        <div class="flex items-center gap-3 shrink-0">
          <Link href="/admin/wkp/create">
            <GNButton variant="primary" size="md" class="gap-1.5 font-semibold">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Tambah WKP Baru
            </GNButton>
          </Link>
        </div>
      </div>

      <!-- Filters Row -->
      <div class="p-4 rounded-xl bg-white border border-gn-border flex flex-wrap items-center gap-3 text-xs">
        <div class="relative flex-1 min-w-[200px]">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama atau kode WKP..."
            class="w-full text-xs rounded-lg border border-gn-border bg-gn-bg pl-8 pr-3 py-2 text-gn-text placeholder-gn-text-secondary focus:border-gn-deep-forest focus:outline-none"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <select v-model="status" class="rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
          <option value="">Semua Status</option>
          <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>

        <select v-model="verification" class="rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
          <option value="">Semua Verifikasi</option>
          <option v-for="v in verificationStatuses" :key="v.value" :value="v.value">{{ v.label }}</option>
        </select>

        <select v-model="published" class="rounded-lg border border-gn-border px-3 py-2 text-gn-text bg-white">
          <option value="">Semua Publikasi</option>
          <option value="1">Published (Tayang)</option>
          <option value="0">Draft (Tersimpan)</option>
        </select>
      </div>

      <!-- Table of WKPs -->
      <div v-if="wkps.data.length > 0" class="bg-white rounded-xl border border-gn-border overflow-x-auto shadow-xs">
        <table class="min-w-full divide-y divide-gn-border text-xs text-left">
          <thead class="bg-gn-bg text-gn-text-secondary uppercase text-2xs font-semibold">
            <tr>
              <th class="px-6 py-3.5">Nama WKP & Kode</th>
              <th class="px-6 py-3.5">Lokasi</th>
              <th class="px-6 py-3.5">Status</th>
              <th class="px-6 py-3.5">Verifikasi</th>
              <th class="px-6 py-3.5 text-right">Potensi</th>
              <th class="px-6 py-3.5">Publikasi</th>
              <th class="px-6 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gn-border">
            <tr v-for="wkp in wkps.data" :key="wkp.id" class="hover:bg-gn-bg/50">
              <td class="px-6 py-4">
                <p class="font-bold text-gn-text">{{ wkp.name }}</p>
                <span class="font-mono text-2xs text-gn-text-secondary">{{ wkp.code || 'Tanpa Kode' }}</span>
              </td>
              <td class="px-6 py-4">
                <span class="block font-medium">{{ wkp.province }}</span>
                <span class="text-2xs text-gn-text-secondary">{{ wkp.island }}</span>
              </td>
              <td class="px-6 py-4">
                <GNBadge :status="wkp.development_status" />
              </td>
              <td class="px-6 py-4">
                <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded border" :class="wkp.verification_status === 'official' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-gray-100 text-gray-700 border-gray-200'">
                  {{ wkp.verification_status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right font-semibold text-gn-deep-forest">
                {{ wkp.proven_potential_mwe ? wkp.proven_potential_mwe + ' MWe' : '—' }}
              </td>
              <td class="px-6 py-4">
                <button
                  @click="togglePublish(wkp)"
                  class="cursor-pointer text-2xs font-semibold px-2.5 py-1 rounded-full transition-colors"
                  :class="wkp.published ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200'"
                >
                  {{ wkp.published ? 'Published' : 'Draft' }}
                </button>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <Link :href="`/admin/wkp/${wkp.id}/edit`" class="text-xs font-semibold text-gn-deep-forest hover:underline">
                  Edit
                </Link>
                <button @click="deleteWkp(wkp)" class="text-xs font-semibold text-red-600 hover:underline">
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <GNEmptyState
        v-else
        title="Tidak Ada WKP yang Ditemukan"
        description="Belum ada data Wilayah Kerja yang sesuai dengan filter pencarian ini."
        actionText="Tambah WKP Baru"
        actionHref="/admin/wkp/create"
      />

      <!-- Pagination -->
      <div v-if="wkps.last_page > 1" class="flex justify-center gap-1.5 text-xs">
        <Link
          v-for="link in wkps.links"
          :key="link.label"
          :href="link.url || '#'"
          v-html="link.label"
          class="px-3 py-2 rounded-lg border transition-colors"
          :class="[
            link.active
              ? 'bg-gn-deep-forest text-white border-gn-deep-forest font-bold'
              : link.url
              ? 'bg-white border-gn-border text-gn-text hover:bg-gn-bg'
              : 'bg-gray-100 border-gray-200 text-gray-400 pointer-events-none'
          ]"
        />
      </div>
    </div>
  </AdminLayout>
</template>
