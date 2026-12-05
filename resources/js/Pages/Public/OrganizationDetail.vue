<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

const props = defineProps<{
  organization: {
    id: number
    name: string
    slug: string
    type: string
    description: string
    website?: string
    contact_email?: string
    researchers: any[]
    wkps_operated: any[]
    wkps_developed: any[]
  }
}>()

const typeLabels: Record<string, string> = {
  institute: 'Institut',
  academic: 'Akademik',
  developer: 'Pengembang',
  operator: 'Operator',
  ngo: 'Asosiasi / NGO',
  government: 'Pemerintah',
}
</script>

<template>
  <Head :title="`${organization.name} — Organisasi GEONUSA`" />

  <PublicLayout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-gn-text-secondary mb-6">
        <Link href="/organizations" class="hover:text-gn-deep-forest">Organisasi</Link>
        <span>/</span>
        <span class="text-gn-text font-medium line-clamp-1">{{ organization.name }}</span>
      </nav>

      <!-- Header -->
      <div class="mb-8">
        <span class="text-2xs font-semibold uppercase px-2 py-0.5 rounded bg-gn-soft text-gn-deep-forest mb-3 inline-block">
          {{ typeLabels[organization.type] || organization.type }}
        </span>
        <h1 class="text-2xl md:text-3xl font-semibold tracking-tight text-gn-text leading-tight">
          {{ organization.name }}
        </h1>
        <p class="text-sm text-gn-text-secondary mt-2 leading-relaxed max-w-3xl">
          {{ organization.description }}
        </p>

        <div class="flex flex-wrap items-center gap-4 mt-4 text-xs text-gn-text-secondary">
          <a
            v-if="organization.website"
            :href="organization.website"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center gap-1 text-gn-deep-forest hover:underline"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
            </svg>
            {{ organization.website }}
          </a>
          <span v-if="organization.contact_email" class="flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            {{ organization.contact_email }}
          </span>
        </div>
      </div>

      <!-- Affiliated Researchers -->
      <div v-if="organization.researchers && organization.researchers.length > 0" class="mb-8">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-4">Peneliti Terafiliasi</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <GNCard v-for="researcher in organization.researchers" :key="researcher.id" hoverable>
            <div class="flex items-start gap-3">
              <div class="w-10 h-10 rounded-full bg-[#C9F330] text-[#142608] flex items-center justify-center text-sm font-bold shrink-0">
                {{ researcher.name.charAt(0) }}
              </div>
              <div class="space-y-1">
                <Link :href="'/researchers/' + researcher.slug" class="text-sm font-bold text-[#111C10] hover:text-[#5C9A11] transition-colors">
                  {{ researcher.name }}
                </Link>
                <p class="text-2xs text-[#5A6B58]">{{ researcher.title }}</p>
                <p class="text-2xs text-[#8A998E]">{{ researcher.institution }}</p>
                <div v-if="researcher.expertise_areas" class="flex flex-wrap gap-1.5 mt-1.5">
                  <span
                    v-for="area in (researcher.expertise_areas || []).slice(0, 3)"
                    :key="area"
                    class="text-2xs px-2 py-0.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-medium"
                  >
                    {{ area }}
                  </span>
                </div>
              </div>
            </div>
          </GNCard>
        </div>
      </div>

      <!-- WKP Associations -->
      <div v-if="(organization.wkps_developed && organization.wkps_developed.length > 0) || (organization.wkps_operated && organization.wkps_operated.length > 0)" class="mb-8">
        <h2 class="text-sm font-bold text-gn-text uppercase tracking-wider mb-4">Wilayah Kerja Terkait</h2>
        <div class="space-y-3">
          <GNCard v-for="wkp in [...(organization.wkps_developed || []), ...(organization.wkps_operated || [])]" :key="wkp.id" hoverable>
            <div class="flex items-center justify-between">
              <div>
                <Link :href="'/wkp/' + wkp.slug" class="text-sm font-bold text-[#111C10] hover:text-[#5C9A11] transition-colors">
                  {{ wkp.name }}
                </Link>
                <p class="text-2xs text-[#5A6B58] mt-0.5">
                  {{ wkp.province }} · {{ wkp.development_status }}
                </p>
              </div>
              <Link :href="'/wkp/' + wkp.slug" class="text-xs font-semibold text-[#5C9A11] hover:text-[#3F6B0B] transition-colors">
                Lihat →
              </Link>
            </div>
          </GNCard>
        </div>
      </div>

      <GNEmptyState
        v-if="(!organization.researchers || organization.researchers.length === 0) && (!organization.wkps_developed || organization.wkps_developed.length === 0) && (!organization.wkps_operated || organization.wkps_operated.length === 0)"
        title="Data Terafiliasi Belum Tersedia"
        description="Informasi peneliti dan wilayah kerja yang berafiliasi dengan organisasi ini sedang dalam proses verifikasi."
      />

      <!-- Back Link -->
      <div class="pt-4 border-t border-[#EFF3EA]">
        <Link href="/organizations" class="text-sm font-semibold text-[#5C9A11] hover:text-[#3F6B0B] transition-colors">
          ← Kembali ke Direktori Organisasi
        </Link>
      </div>
    </div>
  </PublicLayout>
</template>

