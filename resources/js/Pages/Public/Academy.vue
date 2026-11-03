<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Geothermal Academy — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">Edukasi Berbasis Data</span>
        <h1 class="text-3xl font-extrabold text-gn-text">Geothermal Academy</h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          Modul edukasi dan peningkatan kapasitas geosains panas bumi yang terhubung langsung dengan studi kasus nyata wilayah kerja di Indonesia.
        </p>
      </div>

      <div class="bg-white rounded-2xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Modul Pembelajaran Geothermal Academy (Phase 3)"
          description="Materi kurikulum geologi reservoir, pengeboran, dan studi kelayakan PLTP sedang dikembangkan oleh tim ahli GEONUSA Institute."
        />
      </div>
    </div>
  </PublicLayout>
</template>

