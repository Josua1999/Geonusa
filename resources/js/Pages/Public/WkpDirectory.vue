<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Direktori WKP — Wilayah Kerja Panas Bumi" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">Database Nasional</span>
          <h1 class="text-3xl font-extrabold text-gn-text">WKP Directory</h1>
          <p class="text-sm text-gn-text-secondary mt-1">
            Katalog Wilayah Kerja Panas Bumi Indonesia dengan status tahapan eksplorasi, pengembang, dan kapasitas teruji.
          </p>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Direktori WKP Sedang Dalam Proses Verifikasi"
          description="Data Wilayah Kerja Panas Bumi sedang diselaraskan dengan Keputusan Menteri ESDM dan dokumen konsesi resmi. Pada Phase 1, seluruh profil komprehensif WKP akan dapat ditelusuri di sini."
          actionText="Kembali ke Beranda"
          actionHref="/"
        />
      </div>
    </div>
  </PublicLayout>
</template>
