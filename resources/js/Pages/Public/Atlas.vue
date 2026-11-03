<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Geothermal Atlas Indonesia — Peta Interaktif" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">Eksplorasi Spasial</span>
        <h1 class="text-3xl font-extrabold text-gn-text">Geothermal Atlas Indonesia</h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          Peta geospasial interaktif Wilayah Kerja Panas Bumi, klaster vulkanik, dan sebaran potensi energi geothermal nasional.
        </p>
      </div>

      <div class="bg-white rounded-2xl border border-gn-border p-6 shadow-xs min-h-[500px] flex items-center justify-center">
        <GNEmptyState
          title="Modul Peta Geothermal Atlas Sedang Disiapkan (Phase 1)"
          description="Engine MapLibre GL JS dan layer vector PostGIS sedang dikonfigurasi. Anda akan dapat menjelajahi polygon resmi batas WKP, sebaran titik sumur, dan manifestasi panas bumi Indonesia pada Phase 1."
          actionText="Buka Direktori WKP"
          actionHref="/wkp"
        />
      </div>
    </div>
  </PublicLayout>
</template>
