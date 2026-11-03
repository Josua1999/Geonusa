<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Geothermal Wells — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Wells & Drilling Management
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Database Sumur Panas Bumi Kosong"
          description="Mencakup inventarisasi sumur eksplorasi, delineasi, produksi, injeksi, kedalaman akhir, temperatur bawah permukaan, dan laju alir fluida."
        />
      </div>
    </div>
  </AdminLayout>
</template>

