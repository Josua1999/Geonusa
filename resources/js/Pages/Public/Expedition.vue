<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Ekspedisi Panas Bumi Nusantara — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="mb-8">
        <span class="text-xs font-semibold text-gn-deep-forest uppercase tracking-wider block mb-1">Dokumentasi Lapangan Asli</span>
        <h1 class="text-3xl font-extrabold text-gn-text">Ekspedisi Panas Bumi Nusantara</h1>
        <p class="text-sm text-gn-text-secondary mt-1">
          “Mendekatkan Potensi Panas Bumi pada Pemiliknya.” Catatan observasi, foto autentik berkoordinat, dan riset sosial masyarakat lingkar panas bumi.
        </p>
      </div>

      <div class="bg-white rounded-2xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Dokumentasi Ekspedisi Nusantara"
          description="Laporan observasi lapangan tim GEONUSA Institute akan dipublikasikan secara transparan dengan koordinat geospasial terverifikasi."
        />
      </div>
    </div>
  </PublicLayout>
</template>

