<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Geothermal Fields — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Geothermal Fields Management
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Belum Ada Lapangan Geotermal Terdaftar"
          description="Entitas geothermal field dikaitkan dengan induk WKP dan menampung klaster sumur serta manifestasi permukaan."
        />
      </div>
    </div>
  </AdminLayout>
</template>

