<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

defineProps<{
  slug: string
}>()
</script>

<template>
  <Head title="Detail WKP — GEONUSA" />

  <PublicLayout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="bg-white rounded-2xl border border-gn-border p-8 shadow-xs">
        <GNEmptyState
          title="Profil Wilayah Kerja Sedang Dipersiapkan"
          :description="`Data detail untuk entitas WKP (${slug}) sedang diverifikasi pada database backend GEONUSA.`"
          actionText="Kembali ke Direktori"
          actionHref="/wkp"
        />
      </div>
    </div>
  </PublicLayout>
</template>
