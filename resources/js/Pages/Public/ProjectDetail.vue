<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const props = defineProps<{
  project: {
    id: number
    name: string
    slug: string
    type: string
    status: string
    start_date: string
    end_date: string
    budget_usd: number
    description: string
    wkp?: {
      id: number
      name: string
      slug: string
      province: string
      developer?: { name: string }
      operator?: { name: string }
    }
    data_source?: { name: string; url: string }
  }
}>()

const typeLabels: Record<string, string> = {
  exploration: 'Eksplorasi',
  development: 'Pengembangan',
  expansion: 'Ekspansi',
  rehabilitation: 'Rehabilitasi',
}

const statusLabels: Record<string, string> = {
  planned: 'Direncanakan',
  active: 'Aktif',
  completed: 'Selesai',
  cancelled: 'Dibatalkan',
  suspended: 'Ditangguhkan',
}

const formatCurrency = (amount: number) => {
  if (!amount) return '-'
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
  }).format(amount)
}

const formatDate = (dateStr: string) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>

<template>
  <Head :title="`${project.name} — Proyek Panas Bumi`" />

  <PublicLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-6">
        <Link href="/projects" class="hover:text-gn-deep-forest">Proyek</Link>
        <span>/</span>
        <span class="text-gn-text font-medium line-clamp-1">{{ project.name }}</span>
      </nav>

      <!-- Header -->
      <div class="mb-8">
        <div class="flex flex-wrap items-center gap-2 mb-3">
          <span class="text-2xs font-semibold uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest">
            {{ statusLabels[project.status] || project.status }}
          </span>
          <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border">
            {{ typeLabels[project.type] || project.type }}
          </span>
        </div>

        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-gn-text leading-tight">
          {{ project.name }}
        </h1>
      </div>

      <!-- Key Metrics -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <GNCard>
          <p class="text-2xs text-gn-text-secondary uppercase font-semibold mb-1">Estimasi Investasi</p>
          <p class="text-xl font-bold text-gn-deep-forest">{{ formatCurrency(project.budget_usd) }}</p>
        </GNCard>
        <GNCard>
          <p class="text-2xs text-gn-text-secondary uppercase font-semibold mb-1">Mulai</p>
          <p class="text-base font-bold text-gn-text">{{ formatDate(project.start_date) }}</p>
        </GNCard>
        <GNCard>
          <p class="text-2xs text-gn-text-secondary uppercase font-semibold mb-1">Target Selesai</p>
          <p class="text-base font-bold text-gn-text">{{ formatDate(project.end_date) }}</p>
        </GNCard>
      </div>

      <!-- Description -->
      <GNCard class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">Deskripsi Proyek</h2>
        <p class="text-sm text-gn-text-secondary leading-relaxed whitespace-pre-line">{{ project.description }}</p>
      </GNCard>

      <!-- Linked WKP -->
      <GNCard v-if="project.wkp" class="mb-6" hoverable>
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">Wilayah Kerja Terkait</h2>
        <div class="flex items-center justify-between">
          <div>
            <Link :href="'/wkp/' + project.wkp.slug" class="text-sm font-bold text-gn-deep-forest hover:underline">
              {{ project.wkp.name }}
            </Link>
            <p class="text-2xs text-gn-text-secondary mt-0.5">{{ project.wkp.province }}</p>
            <div class="flex items-center gap-3 mt-1 text-2xs text-gn-text-secondary">
              <span v-if="project.wkp.developer">Pengembang: <strong>{{ project.wkp.developer.name }}</strong></span>
              <span v-if="project.wkp.operator">Operator: <strong>{{ project.wkp.operator.name }}</strong></span>
            </div>
          </div>
          <Link :href="'/wkp/' + project.wkp.slug" class="text-xs font-semibold text-gn-deep-forest hover:underline">
            Buka WKP →
          </Link>
        </div>
      </GNCard>

      <!-- Data Provenance -->
      <GNCard v-if="project.data_source" class="mb-6">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-3">Sumber Data</h2>
        <div class="text-xs text-gn-text-secondary">
          <p class="font-semibold text-gn-text">{{ project.data_source.name }}</p>
          <a
            v-if="project.data_source.url"
            :href="project.data_source.url"
            target="_blank"
            rel="noopener noreferrer"
            class="text-gn-deep-forest hover:underline"
          >
            {{ project.data_source.url }}
          </a>
        </div>
      </GNCard>

      <!-- Back Link -->
      <div class="pt-4 border-t border-gn-border">
        <Link href="/projects" class="text-sm font-semibold text-gn-deep-forest hover:underline">
          ← Kembali ke Daftar Proyek
        </Link>
      </div>
    </div>
  </PublicLayout>
</template>

