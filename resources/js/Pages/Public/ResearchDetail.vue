<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const props = defineProps<{
  publication: any
}>()

const copied = ref(false)

const copyCitation = () => {
  const authors = Array.isArray(props.publication.authors) ? props.publication.authors.join(', ') : props.publication.authors
  const year = props.publication.publication_date ? new Date(props.publication.publication_date).getFullYear() : '2023'
  const text = `${authors} (${year}). ${props.publication.title}. ${props.publication.journal || ''}. DOI: ${props.publication.doi || ''}`

  navigator.clipboard.writeText(text).then(() => {
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 2000)
  })
}
</script>

<template>
  <Head :title="`${publication.title} — Publikasi Riset GEONUSA`" />

  <PublicLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-4">
        <Link href="/" class="hover:text-gn-text">Beranda</Link>
        <span>/</span>
        <Link href="/research" class="hover:text-gn-text">Research Repository</Link>
        <span>/</span>
        <span class="text-gn-text font-semibold truncate">{{ publication.slug }}</span>
      </nav>

      <!-- Publication Meta -->
      <div class="mb-6 space-y-3">
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-2xs font-mono uppercase px-2.5 py-0.5 rounded-full bg-gn-soft text-gn-deep-forest font-semibold">
            {{ publication.type?.replace(/_/g, ' ') }}
          </span>
          <span v-if="publication.doi" class="text-2xs font-mono text-gn-text-secondary">
            DOI: {{ publication.doi }}
          </span>
          <span v-if="publication.publication_date" class="text-2xs text-gn-text-secondary font-mono">
            · {{ publication.publication_date }}
          </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-semibold text-gn-text tracking-tight leading-snug">
          {{ publication.title }}
        </h1>

        <!-- Authors -->
        <p class="text-sm font-semibold text-gn-deep-forest">
          {{ Array.isArray(publication.authors) ? publication.authors.join(', ') : publication.authors }}
        </p>

        <p class="text-xs text-gn-text-secondary">
          Dipublikasikan pada: <strong class="text-gn-text">{{ publication.journal }}</strong> <span v-if="publication.publisher">({{ publication.publisher }})</span>
        </p>
      </div>

      <!-- Actions: DOI, Citation, WKP Link -->
      <div class="flex flex-wrap items-center gap-3 mb-8 p-4 rounded-[24px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)] text-xs">
        <a
          v-if="publication.doi"
          :href="'https://doi.org/' + publication.doi"
          target="_blank"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#C9F330] text-[#142608] hover:bg-[#BAE622] font-semibold transition-colors"
        >
          <span>Akses Rujukan DOI Resmi</span>
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
          </svg>
        </a>

        <button
          @click="copyCitation"
          class="px-4 py-2 rounded-full bg-[#F4FCE3] text-[#3F6B0B] hover:bg-[#E7F8C4] font-semibold flex items-center gap-1.5 transition-colors"
        >
          <svg class="w-3.5 h-3.5 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" />
          </svg>
          <span>{{ copied ? 'Sitasi Tersalin!' : 'Salin Sitasi (APA)' }}</span>
        </button>

        <Link
          v-if="publication.wkp"
          :href="'/wkp/' + publication.wkp.slug"
          class="ml-auto text-xs text-[#5C9A11] font-semibold hover:text-[#3F6B0B] transition-colors"
        >
          Buka Wilayah Kerja {{ publication.wkp.name }} →
        </Link>
      </div>

      <!-- Abstract Card -->
      <GNCard class="mb-8">
        <template #header>
          <h3 class="text-sm font-bold text-[#111C10]">Abstrak Ilmiah (Abstract)</h3>
        </template>
        <p class="text-xs text-[#5A6B58] leading-relaxed text-justify">
          {{ publication.abstract }}
        </p>

        <!-- Keywords -->
        <div v-if="publication.keywords" class="mt-6 pt-4 border-t border-[#EFF3EA]">
          <span class="text-2xs font-semibold text-[#8A998E] uppercase tracking-wider block mb-2">Kata Kunci (Keywords):</span>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="kw in (Array.isArray(publication.keywords) ? publication.keywords : [])"
              :key="kw"
              class="text-xs px-3 py-1 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-medium"
            >
              {{ kw }}
            </span>
          </div>
        </div>
      </GNCard>
    </div>
  </PublicLayout>
</template>

