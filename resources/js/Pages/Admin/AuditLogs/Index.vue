<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  logs: {
    data: any[]
    links: any[]
    current_page: number
    last_page: number
    total: number
  }
  filters: {
    action?: string
  }
}>()

const action = ref(props.filters.action || '')

const applyFilters = () => {
  router.get(
    '/admin/audit-logs',
    { action: action.value || undefined },
    { preserveState: true, replace: true }
  )
}

watch(action, applyFilters)

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}
</script>

<template>
  <Head title="Audit Logs & Governance — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      System Audit Logs & Governance
    </template>

    <div class="space-y-6">
      <!-- Filter Bar -->
      <div class="flex items-center gap-3">
        <select v-model="action" class="rounded-lg border border-gn-border bg-white px-3 py-2 text-xs text-gn-text">
          <option value="">Semua Aksi Audit</option>
          <option value="created">Created</option>
          <option value="updated">Updated</option>
          <option value="deleted">Deleted</option>
          <option value="published">Published</option>
          <option value="verified">Verified</option>
          <option value="downloaded">Downloaded</option>
          <option value="login">Login</option>
        </select>
      </div>

      <!-- Logs Table -->
      <GNCard v-if="logs.data.length > 0">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="text-2xs text-gn-text-secondary uppercase border-b border-gn-border bg-gn-bg">
              <tr>
                <th class="py-2.5 px-3">Waktu</th>
                <th class="py-2.5 px-3">Pengguna</th>
                <th class="py-2.5 px-3">Aksi</th>
                <th class="py-2.5 px-3">Entitas Auditable</th>
                <th class="py-2.5 px-3">IP Address</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gn-border">
              <tr v-for="log in logs.data" :key="log.id" class="hover:bg-gn-soft/20 transition-colors">
                <td class="py-2.5 px-3 font-mono text-2xs text-gn-text-secondary">
                  {{ formatDate(log.created_at) }}
                </td>
                <td class="py-2.5 px-3">
                  <span v-if="log.user" class="font-semibold text-gn-text">{{ log.user.name }}</span>
                  <span v-else class="text-gn-text-secondary">System / Guest</span>
                </td>
                <td class="py-2.5 px-3">
                  <span class="px-2 py-0.5 rounded text-2xs font-mono uppercase bg-gn-soft text-gn-deep-forest font-semibold">
                    {{ log.action }}
                  </span>
                </td>
                <td class="py-2.5 px-3 font-mono text-2xs text-gn-text">
                  {{ log.auditable_type }} #{{ log.auditable_id }}
                </td>
                <td class="py-2.5 px-3 font-mono text-2xs text-gn-text-secondary">
                  {{ log.ip_address || '127.0.0.1' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </GNCard>

      <GNEmptyState
        v-else
        title="Belum Ada Log Aktivitas"
        description="Log audit sistem akan otomatis tercatat setiap kali ada perubahan data entitas, publikasi, verifikasi, atau unduhan."
      />
    </div>
  </AdminLayout>
</template>
