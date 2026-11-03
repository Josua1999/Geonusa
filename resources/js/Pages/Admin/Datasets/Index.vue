<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'
</script>

<template>
  <Head title="Datasets & Files — GEONUSA Control Center" />

  <AdminLayout>
    <template #title>
      Dataset & File Management
    </template>

    <div class="space-y-6">
      <div class="bg-white rounded-xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Belum Ada Dataset Publikasi"
          description="Repositori dataset teknis panas bumi dengan kontrol akses berjenjang (Public, Registered, Researcher, Restricted)."
        />
      </div>
    </div>
  </AdminLayout>
</template>

