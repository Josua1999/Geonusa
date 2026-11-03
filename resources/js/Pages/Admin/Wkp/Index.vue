<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="WKP Management — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Wilayah Kerja Panas Bumi (WKP) Management
    </template>

    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <p class="text-xs text-gn-text-secondary">
          Kelola entitas WKP, perbarui status eksplorasi, unggah polygon spasial, dan validasi data sebelum publikasi.
        </p>
      </div>

      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Belum Ada Wilayah Kerja Terdaftar"
          description="Tambahkan entitas WKP pertama beserta informasi pengembang, operator, potensi MWe, dan batas spasial resmi."
          actionText="Tambah WKP Baru (Phase 1)"
        />
      </div>
    </div>
  </AdminLayout>
</template>
