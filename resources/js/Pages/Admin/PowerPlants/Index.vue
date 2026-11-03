<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Power Plants — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Power Plants (PLTP) Management
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Fasilitas PLTP Belum Terdaftar"
          description="Mencatat data teknis unit pembangkit, kapasitas terpasang (MW), teknologi siklus turbin (single flash, binary), dan tanggal Commercial Operation Date (COD)."
        />
      </div>
    </div>
  </AdminLayout>
</template>

