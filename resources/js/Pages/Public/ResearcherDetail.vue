<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'

const props = defineProps<{
  researcher: {
    id: number
    name: string
    slug: string
    title: string
    institution: string
    bio: string
    expertise_areas: string[]
    scopus_id?: string
    orcid_id?: string
    google_scholar_url?: string
    email?: string
    organization?: { id: number; name: string; slug: string; type: string }
  }
}>()
</script>

<template>
  <Head :title="`${researcher.name} — Peneliti Panas Bumi`" />

  <PublicLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <!-- Breadcrumb -->
      <nav class="flex items-center gap-2 text-xs text-[#8A998E] mb-6">
        <Link href="/researchers" class="hover:text-[#5C9A11] transition-colors">Peneliti</Link>
        <span>/</span>
        <span class="text-[#111C10] font-medium">{{ researcher.name }}</span>
      </nav>

      <!-- Profile Header -->
      <GNCard class="mb-8">
        <div class="flex flex-col md:flex-row items-start gap-6">
          <div class="w-20 h-20 rounded-full bg-[#C9F330] text-[#142608] flex items-center justify-center text-3xl font-bold shrink-0">
            {{ researcher.name.charAt(0) }}
          </div>

          <div class="flex-1 space-y-3">
            <div>
              <h1 class="text-2xl font-semibold tracking-tight text-[#111C10]">
                {{ researcher.name }}
              </h1>
              <p class="text-sm text-[#5C9A11] font-semibold mt-0.5">
                {{ researcher.title }}
              </p>
              <p class="text-sm text-[#5A6B58]">
                {{ researcher.institution }}
              </p>
            </div>

            <p class="text-sm text-[#5A6B58] leading-relaxed">
              {{ researcher.bio }}
            </p>

            <!-- Expertise Areas -->
            <div v-if="researcher.expertise_areas && researcher.expertise_areas.length > 0">
              <h3 class="text-2xs font-bold text-[#8A998E] uppercase tracking-wider mb-2">Bidang Keahlian</h3>
              <div class="flex flex-wrap gap-2">
                <span
                  v-for="area in researcher.expertise_areas"
                  :key="area"
                  class="text-xs px-3 py-1 rounded-full bg-[#F4FCE3] text-[#3F6B0B] font-medium"
                >
                  {{ area }}
                </span>
              </div>
            </div>

            <!-- Academic IDs -->
            <div class="flex flex-wrap items-center gap-3 pt-2">
              <a
                v-if="researcher.orcid_id"
                :href="`https://orcid.org/${researcher.orcid_id}`"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-xs px-3.5 py-1.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] hover:bg-[#E7F8C4] font-medium transition-colors"
              >
                <svg class="w-4 h-4 text-[#5C9A11]" viewBox="0 0 24 24" fill="currentColor">
                  <path d="M12 0C5.372 0 0 5.372 0 12s5.372 12 12 12 12-5.372 12-12S18.628 0 12 0zM7.369 4.378c.525 0 .947.431.947.947s-.422.947-.947.947a.95.95 0 01-.947-.947c0-.525.422-.947.947-.947zm-.722 3.038h1.444v10.041H6.647V7.416zm3.562 0h3.9c3.712 0 5.344 2.653 5.344 5.025 0 2.578-2.016 5.025-5.325 5.025h-3.919V7.416zm1.444 1.303v7.444h2.297c3.272 0 4.022-2.484 4.022-3.722 0-1.397-.881-3.722-3.916-3.722h-2.403z"/>
                </svg>
                ORCID: {{ researcher.orcid_id }}
              </a>

              <a
                v-if="researcher.scopus_id"
                :href="`https://www.scopus.com/authid/detail.uri?authorId=${researcher.scopus_id}`"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-xs px-3.5 py-1.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] hover:bg-[#E7F8C4] font-medium transition-colors"
              >
                <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                Scopus ID: {{ researcher.scopus_id }}
              </a>

              <a
                v-if="researcher.google_scholar_url"
                :href="researcher.google_scholar_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-xs px-3.5 py-1.5 rounded-full bg-[#F4FCE3] text-[#3F6B0B] hover:bg-[#E7F8C4] font-medium transition-colors"
              >
                <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                Google Scholar
              </a>

              <a
                v-if="researcher.email"
                :href="`mailto:${researcher.email}`"
                class="inline-flex items-center gap-1.5 text-xs px-3.5 py-1.5 rounded-full bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#3F6B0B] font-medium transition-colors"
              >
                <svg class="w-4 h-4 text-[#5C9A11]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                {{ researcher.email }}
              </a>
            </div>
          </div>
        </div>
      </GNCard>

      <!-- Affiliated Organization -->
      <GNCard v-if="researcher.organization" class="mb-6" hoverable>
        <h2 class="text-sm font-bold text-[#111C10] uppercase tracking-wider mb-3">Afiliasi Organisasi</h2>
        <Link :href="'/organizations/' + researcher.organization.slug" class="flex items-center gap-3 group">
          <div class="w-10 h-10 rounded-2xl bg-[#F4FCE3] text-[#3F6B0B] flex items-center justify-center text-sm font-bold shrink-0">
            {{ researcher.organization.name.charAt(0) }}
          </div>
          <div>
            <p class="text-sm font-bold text-[#111C10] group-hover:text-[#5C9A11] transition-colors">
              {{ researcher.organization.name }}
            </p>
            <p class="text-2xs text-[#8A998E] capitalize">{{ researcher.organization.type }}</p>
          </div>
        </Link>
      </GNCard>

      <!-- Back Link -->
      <div class="pt-4 border-t border-[#EFF3EA]">
        <Link href="/researchers" class="text-sm font-semibold text-[#5C9A11] hover:text-[#3F6B0B] transition-colors">
          ← Kembali ke Direktori Peneliti
        </Link>
      </div>
    </div>
  </PublicLayout>
</template>

