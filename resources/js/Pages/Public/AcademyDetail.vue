<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'

const props = defineProps<{
  module: {
    id: number
    title: string
    slug: string
    category: string
    summary: string
    content: string
    level: string
    estimated_minutes: number
    order_num: number
    wkp?: { id: number; name: string; slug: string }
    dataset?: { id: number; name: string; slug: string }
    research_publication?: { id: number; title: string; slug: string; doi?: string }
  }
  previousModule?: { id: number; title: string; slug: string; category: string } | null
  nextModule?: { id: number; title: string; slug: string; category: string } | null
}>()

const categoryLabels: Record<string, string> = {
  fundamentals: 'Dasar Geothermal',
  geology: 'Geologi',
  geophysics: 'Geofisika',
  geochemistry: 'Geokimia',
  drilling: 'Pengeboran',
  power_plant: 'Pembangkit Listrik',
}

const levelLabels: Record<string, string> = {
  beginner: 'Pemula',
  intermediate: 'Menengah',
  advanced: 'Lanjutan',
}

const levelColors: Record<string, string> = {
  beginner: 'bg-blue-50 text-blue-700',
  intermediate: 'bg-amber-50 text-amber-700',
  advanced: 'bg-rose-50 text-rose-700',
}
</script>

<template>
  <Head :title="`${module.title} — Geothermal Academy`" />

  <PublicLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-6">
        <Link href="/academy" class="hover:text-gn-deep-forest">Geothermal Academy</Link>
        <span>/</span>
        <span class="text-gn-text font-medium">{{ module.title }}</span>
      </nav>

      <!-- Module Header -->
      <div class="mb-8">
        <div class="flex flex-wrap items-center gap-2 mb-3">
          <span class="text-2xs font-mono uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest font-semibold">
            {{ categoryLabels[module.category] || module.category }}
          </span>
          <span
            :class="[
              'text-2xs px-2 py-0.5 rounded font-medium',
              levelColors[module.level] || 'bg-gray-50 text-gray-600'
            ]"
          >
            {{ levelLabels[module.level] || module.level }}
          </span>
          <span class="text-2xs text-gn-text-secondary">
            Modul #{{ module.order_num }}
          </span>
        </div>

        <h1 class="text-2xl md:text-3xl font-semibold tracking-tight text-gn-text leading-tight">
          {{ module.title }}
        </h1>

        <p class="text-sm text-gn-text-secondary mt-2 leading-relaxed">
          {{ module.summary }}
        </p>

        <div class="flex items-center gap-4 mt-4 text-xs text-gn-text-secondary">
          <span class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Estimasi {{ module.estimated_minutes }} menit
          </span>
        </div>
      </div>

      <!-- Content Body -->
      <GNCard class="mb-8">
        <div class="prose prose-sm max-w-none text-gn-text prose-headings:text-gn-text prose-h2:text-lg prose-h2:font-bold prose-h2:mt-8 prose-h2:mb-3 prose-h3:text-base prose-h3:font-semibold prose-strong:text-gn-text prose-li:text-gn-text-secondary whitespace-pre-line leading-relaxed text-sm">
          {{ module.content }}
        </div>
      </GNCard>

      <!-- Cross-References -->
      <div v-if="module.wkp || module.dataset || module.research_publication" class="mb-8">
        <h2 class="text-sm font-bold text-[#111C10] mb-3 uppercase tracking-wider">Referensi Terkait</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <GNCard v-if="module.wkp" hoverable>
            <div class="text-center">
              <div class="w-11 h-11 mx-auto mb-2.5 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
              </div>
              <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Studi Kasus WKP</p>
              <Link :href="'/wkp/' + module.wkp.slug" class="text-sm font-bold text-[#111C10] hover:text-[#5C9A11] transition-colors">
                {{ module.wkp.name }}
              </Link>
            </div>
          </GNCard>

          <GNCard v-if="module.dataset" hoverable>
            <div class="text-center">
              <div class="w-11 h-11 mx-auto mb-2.5 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                </svg>
              </div>
              <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Dataset Terkait</p>
              <Link :href="'/data/' + module.dataset.slug" class="text-sm font-bold text-[#111C10] hover:text-[#5C9A11] transition-colors">
                {{ module.dataset.name }}
              </Link>
            </div>
          </GNCard>

          <GNCard v-if="module.research_publication" hoverable>
            <div class="text-center">
              <div class="w-11 h-11 mx-auto mb-2.5 rounded-2xl bg-[#F4FCE3] text-[#5C9A11] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
              </div>
              <p class="text-2xs text-[#8A998E] uppercase font-semibold mb-1">Publikasi Riset</p>
              <Link :href="'/research/' + module.research_publication.slug" class="text-sm font-bold text-[#111C10] hover:text-[#5C9A11] transition-colors">
                {{ module.research_publication.title }}
              </Link>
            </div>
          </GNCard>
        </div>
      </div>

      <!-- Navigation -->
      <div class="flex items-center justify-between border-t border-[#EFF3EA] pt-6">
        <div>
          <Link
            v-if="previousModule"
            :href="'/academy/' + previousModule.slug"
            class="group inline-flex items-center gap-2 text-sm text-[#5A6B58] hover:text-[#5C9A11] transition-colors"
          >
            <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            <div class="text-left">
              <span class="text-2xs uppercase text-[#8A998E] block">Sebelumnya</span>
              <span class="text-xs font-semibold text-[#111C10] group-hover:text-[#5C9A11]">{{ previousModule.title }}</span>
            </div>
          </Link>
        </div>

        <div>
          <Link
            v-if="nextModule"
            :href="'/academy/' + nextModule.slug"
            class="group inline-flex items-center gap-2 text-sm text-gn-text-secondary hover:text-gn-deep-forest"
          >
            <div class="text-right">
              <span class="text-2xs uppercase text-gn-text-secondary block">Selanjutnya</span>
              <span class="text-xs font-semibold text-gn-text group-hover:text-gn-deep-forest">{{ nextModule.title }}</span>
            </div>
            <svg class="w-4 h-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
          </Link>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

