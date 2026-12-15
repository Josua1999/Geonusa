<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

defineProps<{
  stats: {
    total_wkp: number
    verified_wkp: number
    published_wkp: number
    total_fields: number
    total_wells: number
    total_power_plants: number
    total_datasets: number
    total_research: number
    media_custom_count?: number
    media_covered_wkp?: number
    completeness_avg: number
  }
  recentLogs: any[]
  recentWkps: any[]
}>()
</script>

<template>
  <Head title="Admin Dashboard — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Administrative Dashboard & Intelligence Overview
    </template>

    <div class="space-y-6">
      <!-- Data Governance & Quality Banner -->
      <div class="p-4 rounded-xl bg-gn-soft border border-gn-emerald/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-lg bg-gn-deep-forest text-gn-emerald flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
          </div>
          <div>
            <h3 class="text-sm font-bold text-gn-deep-forest">Sistem Tata Kelola Data & Integritas Provenance Aktif</h3>
            <p class="text-xs text-gn-text-secondary">
              Seluruh data spasial dan numerik harus melalui tahap verifikasi sebelum dapat dipublikasikan ke Atlas publik.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <Link
            href="/admin/media"
            class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gn-deep-forest/20 text-gn-deep-forest hover:bg-gn-bg transition-colors"
          >
            Pusat Media ({{ stats.media_covered_wkp ?? 0 }}/{{ stats.total_wkp }})
          </Link>
          <Link
            href="/admin/wkp"
            class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gn-deep-forest text-white hover:bg-gn-forest transition-colors"
          >
            + Input Data WKP
          </Link>
        </div>
      </div>

      <!-- Main Metric Cards (Connected to real DB) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <GNStatCard
          label="Total WKP Terdaftar"
          :value="stats.total_wkp"
          subtext="Wilayah Kerja Panas Bumi tercatat"
          provenance="Database"
        />

        <GNStatCard
          label="WKP Terverifikasi"
          :value="stats.verified_wkp"
          :subtext="`${stats.completeness_avg}% dari total WKP terverifikasi`"
          provenance="Verified Tier"
        />

        <GNStatCard
          label="Dipublikasikan"
          :value="stats.published_wkp"
          subtext="Tayang di Atlas & Direktori Publik"
          provenance="Public Access"
        />

        <GNStatCard
          label="Dataset & Paper"
          :value="stats.total_datasets + stats.total_research"
          subtext="Dokumen geospasial & riset ilmiah"
          provenance="Repository"
        />
      </div>

      <!-- Secondary Breakdown -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-white border border-gn-border">
        <div>
          <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block">Geothermal Fields</span>
          <span class="text-xl font-bold text-gn-text">{{ stats.total_fields }}</span>
          <span class="text-2xs text-gn-text-secondary block">Area Lapangan</span>
        </div>
        <div>
          <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block">Sumur Geothermal</span>
          <span class="text-xl font-bold text-gn-text">{{ stats.total_wells }}</span>
          <span class="text-2xs text-gn-text-secondary block">Eksplorasi & Produksi</span>
        </div>
        <div>
          <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block">Pembangkit Listrik (PLTP)</span>
          <span class="text-xl font-bold text-gn-text">{{ stats.total_power_plants }}</span>
          <span class="text-2xs text-gn-text-secondary block">Fasilitas Unit</span>
        </div>
        <div>
          <span class="text-2xs text-gn-text-secondary uppercase tracking-wider block">Publikasi Riset</span>
          <span class="text-xl font-bold text-gn-text">{{ stats.total_research }}</span>
          <span class="text-2xs text-gn-text-secondary block">Karya Ilmiah</span>
        </div>
      </div>

      <!-- Two column: Recent WKP and Audit Logs -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent WKP -->
        <div class="bg-white border border-gn-border rounded-xl p-5 shadow-xs">
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-gn-border">
            <h3 class="text-sm font-bold text-gn-text">WKP Terbaru</h3>
            <Link href="/admin/wkp" class="text-xs font-semibold text-gn-deep-forest hover:underline">
              Kelola Semua →
            </Link>
          </div>

          <div v-if="recentWkps.length > 0" class="divide-y divide-gn-border">
            <div
              v-for="wkp in recentWkps"
              :key="wkp.id"
              class="py-3 flex items-center justify-between"
            >
              <div>
                <p class="text-xs font-bold text-gn-text">{{ wkp.name }}</p>
                <p class="text-2xs text-gn-text-secondary">{{ wkp.province }} · {{ wkp.code || 'Tanpa Kode' }}</p>
              </div>
              <div class="flex items-center gap-2">
                <GNBadge :status="wkp.development_status" />
                <span
                  class="text-2xs px-2 py-0.5 rounded font-mono"
                  :class="wkp.published ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700'"
                >
                  {{ wkp.published ? 'Published' : 'Draft' }}
                </span>
              </div>
            </div>
          </div>

          <GNEmptyState
            v-else
            title="Belum Ada WKP Terdaftar"
            description="Database WKP masih kosong. Gunakan modul WKP Management untuk menambahkan data resmi pertama."
            actionText="Tambah WKP Pertama"
            actionHref="/admin/wkp"
          />
        </div>

        <!-- Recent Audit Logs -->
        <div class="bg-white border border-gn-border rounded-xl p-5 shadow-xs">
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-gn-border">
            <h3 class="text-sm font-bold text-gn-text">Audit Log & Aktivitas Sistem</h3>
            <Link href="/admin/audit-logs" class="text-xs font-semibold text-gn-deep-forest hover:underline">
              Log Lengkap →
            </Link>
          </div>

          <div v-if="recentLogs.length > 0" class="divide-y divide-gn-border">
            <div
              v-for="log in recentLogs"
              :key="log.id"
              class="py-3 flex items-center justify-between text-xs"
            >
              <div>
                <span class="font-semibold text-gn-text">{{ log.user?.name || 'System' }}</span>
                <span class="text-gn-text-secondary"> melakukan aksi </span>
                <span class="font-mono text-2xs px-1.5 py-0.5 rounded bg-gn-bg border border-gn-border text-gn-deep-forest font-semibold">
                  {{ log.action }}
                </span>
                <p class="text-2xs text-gn-text-secondary mt-0.5">{{ log.created_at }}</p>
              </div>
              <span class="text-2xs font-mono text-gn-text-secondary">{{ log.ip_address || '127.0.0.1' }}</span>
            </div>
          </div>

          <GNEmptyState
            v-else
            title="Belum Ada Log Aktivitas"
            description="Sistem audit log siap merekam setiap modifikasi data, proses publikasi, dan verifikasi secara real-time."
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

