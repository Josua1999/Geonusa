<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Geospatial Layers — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Geospatial Data Management
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Layer Spasial Belum Diunggah"
          description="Unggah file GeoJSON, Shapefile (ZIP), atau GeoPackage dengan sistem koordinat EPSG:4326 untuk diverifikasi dan dipublikasikan ke Atlas."
        />
      </div>
    </div>
  </AdminLayout>
</template>

