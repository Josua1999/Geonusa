<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Audit Logs — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      System Audit Logs & Provenance History
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Audit Log Siap Merekam Transaksi"
          description="Seluruh aksi pembuatan, perubahan data, validasi, dan riwayat akses terekam otomatis dalam tabel audit_logs."
        />
      </div>
    </div>
  </AdminLayout>
</template>

