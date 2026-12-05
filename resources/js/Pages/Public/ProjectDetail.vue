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
          <span class="text-2xs font-semibold uppercase px-3 py-0.5 rounded-full bg-[#C9F330] text-[#142608]">
            {{ statusLabels[project.status] || project.status }}
          </span>
          <span class="text-2xs font-mono uppercase px-3 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F]">
            {{ typeLabels[project.type] || project.type }}
          </span>
        </div>

        <h1 class="text-2xl md:text-3xl font-semibold tracking-tight text-[#111C10] leading-tight">
          {{ project.name }}
        </h1>
      </div>

      <!-- Key Metrics -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <GNCard>
          <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Estimasi Investasi</p>
          <p class="text-xl font-bold text-[#5C9A11]">{{ formatCurrency(project.budget_usd) }}</p>
        </GNCard>
        <GNCard>
          <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Mulai</p>
          <p class="text-base font-bold text-[#111C10]">{{ formatDate(project.start_date) }}</p>
        </GNCard>
        <GNCard>
          <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Target Selesai</p>
          <p class="text-base font-bold text-[#111C10]">{{ formatDate(project.end_date) }}</p>
        </GNCard>
      </div>

      <!-- Description -->
      <GNCard class="mb-6">
        <h2 class="text-sm font-bold text-[#111C10] uppercase tracking-wider mb-3">Deskripsi Proyek</h2>
        <p class="text-sm text-[#5A6B58] leading-relaxed whitespace-pre-line">{{ project.description }}</p>
      </GNCard>

      <!-- Linked WKP -->
      <GNCard v-if="project.wkp" class="mb-6" hoverable>
        <h2 class="text-sm font-bold text-[#111C10] uppercase tracking-wider mb-3">Wilayah Kerja Terkait</h2>
        <div class="flex items-center justify-between">
          <div>
            <Link :href="'/wkp/' + project.wkp.slug" class="text-sm font-bold text-[#5C9A11] hover:underline">
              {{ project.wkp.name }}
            </Link>
            <p class="text-2xs text-[#8A998E] mt-0.5">{{ project.wkp.province }}</p>
            <div class="flex items-center gap-3 mt-1 text-2xs text-[#5A6B58]">
              <span v-if="project.wkp.developer">Pengembang: <strong>{{ project.wkp.developer.name }}</strong></span>
              <span v-if="project.wkp.operator">Operator: <strong>{{ project.wkp.operator.name }}</strong></span>
            </div>
          </div>
          <Link :href="'/wkp/' + project.wkp.slug" class="text-xs font-semibold text-[#5C9A11] hover:underline">
            Buka WKP →
          </Link>
        </div>
      </GNCard>

      <!-- Data Provenance -->
      <GNCard v-if="project.data_source" class="mb-6">
        <h2 class="text-sm font-bold text-[#111C10] uppercase tracking-wider mb-3">Sumber Data</h2>
        <div class="text-xs text-[#5A6B58]">
          <p class="font-semibold text-[#111C10]">{{ project.data_source.name }}</p>
          <a
            v-if="project.data_source.url"
            :href="project.data_source.url"
            target="_blank"
            rel="noopener noreferrer"
            class="text-[#5C9A11] hover:underline"
          >
            {{ project.data_source.url }}
          </a>
        </div>
      </GNCard>

      <!-- Back Link -->
      <div class="pt-4 border-t border-[#EFF3EA]">
        <Link href="/projects" class="text-sm font-semibold text-[#5C9A11] hover:underline">
          ← Kembali ke Daftar Proyek
        </Link>
      </div>
    </div>
  </PublicLayout>
</template>

