<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Research & Papers — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Scientific Research Management
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Koleksi Riset Masih Kosong"
          description="Katalog publikasi ilmiah, tesis, prosiding tahunan geothermal, dan laporan teknis independen."
        />
      </div>
    </div>
  </AdminLayout>
</template>

