<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Research & Publications — GEONUSA Institute" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">Scientific Knowledge</span>
        <h1 class="text-3xl font-extrabold text-gn-text">Research & Publications</h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          Pusat studi, jurnal ilmiah, prosiding konferensi panas bumi, dan laporan teknis institusi geologi.
        </p>
      </div>

      <div class="bg-white rounded-2xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Repositori Penelitian Ilmiah Sedang Disusun"
          description="Koleksi karya ilmiah dan kajian transisi energi geothermal nusantara akan dikatalogkan bersama nomor DOI dan sitasi resmi."
        />
      </div>
    </div>
  </PublicLayout>
</template>

