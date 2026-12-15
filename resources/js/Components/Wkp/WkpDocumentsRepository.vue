<script setup lang="ts">
import { computed, ref } from 'vue'
import { resolveVerificationMeta, safeExternalUrl } from '@/utils/wkpVerification'

export interface RepoDocumentItem {
  id: string
  slug?: string | null
  name: string
  publisher: string
  year: string | number
  category: string
  categoryLabel: string
  summary: string
  url: string | null
  accessStatus: 'open' | 'restricted' | 'broken' | string
  publishedDate?: string | null
  verificationStatus: string
  wkpName: string
}

const props = defineProps<{
  wkpName: string
  documents: any[]
  research: any[]
  datasets: any[]
}>()

const categoryLabels: Record<string, string> = {
  regulation: 'Regulasi & Peraturan',
  wkp_designation: 'Dokumen Penetapan WKP',
  concession: 'Dokumen Pengusahaan',
  exploration_report: 'Laporan Eksplorasi',
  geoscience_report: 'Laporan Geosains',
  geospatial_map: 'Peta Geospasial',
  field_development: 'Pengembangan Lapangan',
  well_facility: 'Sumur & Fasilitas',
  operational_report: 'Laporan Operasional',
  environmental: 'Dokumen Lingkungan',
  csr_report: 'Laporan CSR/TJSL',
  annual_report: 'Laporan Tahunan',
  sustainability_report: 'Laporan Keberlanjutan',
  journal: 'Jurnal Ilmiah',
  scientific_journal: 'Jurnal Ilmiah',
  proceeding: 'Prosiding & Riset',
}

const searchQuery = ref('')
const selectedCategory = ref('all')
const selectedVerification = ref('all')
const copiedDocId = ref<string | null>(null)

const unifiedItems = computed<RepoDocumentItem[]>(() => {
  const list: RepoDocumentItem[] = []

  ;(props.documents || []).forEach((d: any) => {
    const cat = d.category || d.type || 'operational_report'
    list.push({
      id: `doc-${d.id}`,
      slug: d.slug,
      name: d.name,
      publisher: d.publisher || d.data_source?.organization || 'Instansi Terkait',
      year: d.publication_year || (d.published_date ? new Date(d.published_date).getFullYear() : '—'),
      category: cat,
      categoryLabel: categoryLabels[cat] || cat,
      summary: d.description || 'Dokumen referensi resmi Wilayah Kerja Panas Bumi.',
      url: safeExternalUrl(d.source_url),
      accessStatus: d.access_status || (d.source_url ? 'open' : 'restricted'),
      publishedDate: d.published_date ? String(d.published_date).slice(0, 10) : null,
      verificationStatus: d.verification_status || d.data_source?.type || 'official',
      wkpName: props.wkpName,
    })
  })

  ;(props.research || []).forEach((r: any) => {
    const cat = r.type === 'proceeding' ? 'proceeding' : 'journal'
    const authors = Array.isArray(r.authors) ? r.authors.join(', ') : (r.authors || '')
    list.push({
      id: `res-${r.id}`,
      slug: r.slug,
      name: r.title,
      publisher: r.journal || r.publisher || authors || 'Publikasi Ilmiah',
      year: r.publication_date ? new Date(r.publication_date).getFullYear() : '—',
      category: cat,
      categoryLabel: categoryLabels[cat] || 'Publikasi Ilmiah',
      summary: r.abstract || 'Publikasi kajian geosains & rekayasa lapangan.',
      url: safeExternalUrl(r.external_url || (r.doi ? `https://doi.org/${r.doi}` : null)),
      accessStatus: r.access_level === 'public' ? 'open' : 'restricted',
      publishedDate: r.publication_date ? String(r.publication_date).slice(0, 10) : null,
      verificationStatus: 'scientific_publication',
      wkpName: props.wkpName,
    })
  })

  ;(props.datasets || []).forEach((ds: any) => {
    list.push({
      id: `ds-${ds.id}`,
      slug: ds.slug,
      name: ds.name || ds.title,
      publisher: ds.data_source?.organization || 'Katalog Data GEONUSA',
      year: ds.updated_at ? new Date(ds.updated_at).getFullYear() : '—',
      category: 'geospatial_map',
      categoryLabel: 'Peta Geospasial / Dataset',
      summary: ds.description || 'Kumpulan data geospasial dan parameter lapangan WKP.',
      url: safeExternalUrl(ds.source_url),
      accessStatus: ds.source_url ? 'open' : 'restricted',
      publishedDate: null,
      verificationStatus: ds.data_source?.type || 'official',
      wkpName: props.wkpName,
    })
  })

  return list
})

const presentCategories = computed(() => {
  const keys = Array.from(new Set(unifiedItems.value.map((i) => i.category)))
  return keys.map((k) => ({ key: k, label: categoryLabels[k] || k }))
})

const filteredItems = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return unifiedItems.value.filter((item) => {
    const matchCat = selectedCategory.value === 'all' || item.category === selectedCategory.value
    const vCode = resolveVerificationMeta(item.verificationStatus).code
    const matchVer = selectedVerification.value === 'all' || vCode === selectedVerification.value
    const matchQ = !q
      || item.name.toLowerCase().includes(q)
      || item.publisher.toLowerCase().includes(q)
      || item.summary.toLowerCase().includes(q)
    return matchCat && matchVer && matchQ
  })
})

const copyCitation = async (doc: RepoDocumentItem) => {
  if (typeof navigator === 'undefined' || !navigator.clipboard) return
  const citation = `${doc.publisher} (${doc.year}). ${doc.name}.${doc.url ? ` ${doc.url}` : ''}`
  try {
    await navigator.clipboard.writeText(citation)
    copiedDocId.value = doc.id
    setTimeout(() => { copiedDocId.value = null }, 1600)
  } catch {}
}

const resetFilters = () => {
  searchQuery.value = ''
  selectedCategory.value = 'all'
  selectedVerification.value = 'all'
}

const accessBadge = (status: string) => {
  if (status === 'open') return { label: 'Akses Terbuka', cls: 'bg-[#F4FCE3] text-[#4D7C0F]' }
  if (status === 'broken') return { label: 'Tautan Tidak Tersedia', cls: 'bg-rose-50 text-rose-700' }
  return { label: 'Akses Terbatas / Arsip', cls: 'bg-[#F9FBF6] text-[#6D827A]' }
}
</script>

<template>
  <div class="space-y-5">
    <div class="bg-white rounded-[26px] p-5 shadow-[0_12px_32px_rgba(20,38,8,0.045)] space-y-4">
      <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3">
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Cari judul dokumen, penerbit, atau kata kunci..."
          class="flex-1 rounded-xl border border-[#EFF3EA] bg-[#F9FBF6] px-4 py-2.5 text-sm text-[#111C10] placeholder-[#6D827A] focus:border-[#82B82E] focus:bg-white focus:outline-none"
        />

        <select
          v-model="selectedVerification"
          aria-label="Filter status verifikasi dokumen"
          class="rounded-xl border border-[#EFF3EA] bg-[#F9FBF6] px-3.5 py-2.5 text-xs sm:text-sm font-medium text-[#111C10] focus:border-[#82B82E] focus:outline-none"
        >
          <option value="all">Semua Sumber Verifikasi</option>
          <option value="official">Data Resmi Pemerintah</option>
          <option value="company_publication">Data Publikasi Perusahaan</option>
          <option value="scientific_publication">Publikasi Ilmiah</option>
          <option value="secondary_source">Sumber Sekunder</option>
        </select>

        <button
          v-if="searchQuery || selectedCategory !== 'all' || selectedVerification !== 'all'"
          type="button"
          @click="resetFilters"
          class="px-4 py-2.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-xs font-semibold hover:bg-[#C9F330] cursor-pointer shrink-0 transition-colors"
        >
          Reset Filter
        </button>
      </div>

      <div v-if="presentCategories.length > 0" class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-[#EFF3EA]">
        <button
          type="button"
          @click="selectedCategory = 'all'"
          class="px-3 py-1 rounded-full text-xs font-semibold transition-colors cursor-pointer"
          :class="selectedCategory === 'all' ? 'bg-[#C9F330] text-[#142608]' : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
        >
          Semua ({{ unifiedItems.length }})
        </button>
        <button
          v-for="cat in presentCategories"
          :key="cat.key"
          type="button"
          @click="selectedCategory = cat.key"
          class="px-3 py-1 rounded-full text-xs font-semibold transition-colors cursor-pointer"
          :class="selectedCategory === cat.key ? 'bg-[#C9F330] text-[#142608]' : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
        >
          {{ cat.label }}
        </button>
      </div>
    </div>

    <div v-if="filteredItems.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <article
        v-for="doc in filteredItems"
        :id="doc.slug ? `doc-ref-${doc.slug}` : undefined"
        :key="doc.id"
        class="bg-white rounded-[24px] p-5 sm:p-6 shadow-[0_10px_28px_rgba(20,38,8,0.045)] hover:shadow-[0_16px_38px_rgba(20,38,8,0.08)] transition-all duration-200 flex flex-col justify-between gap-4"
      >
        <div class="space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="px-2.5 py-1 rounded-full bg-[#F9FBF6] text-[11px] font-semibold text-[#111C10]">
              {{ doc.categoryLabel }}
            </span>

            <div class="flex items-center gap-1.5">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold" :class="accessBadge(doc.accessStatus).cls">
                {{ accessBadge(doc.accessStatus).label }}
              </span>
              <span
                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                :class="resolveVerificationMeta(doc.verificationStatus).badgeClass"
              >
                {{ resolveVerificationMeta(doc.verificationStatus).label }}
              </span>
            </div>
          </div>

          <h3 class="font-display text-base font-bold text-[#111C10] leading-snug">
            {{ doc.name }}
          </h3>

          <p class="text-xs text-[#5A6B58] leading-relaxed">
            {{ doc.summary }}
          </p>
        </div>

        <div class="pt-3.5 border-t border-[#EFF3EA] flex flex-wrap items-center justify-between gap-3 text-xs">
          <div class="text-[#5A6B58] space-y-0.5">
            <div><strong class="text-[#111C10]">Penerbit:</strong> {{ doc.publisher }}</div>
            <div>
              <strong class="text-[#111C10]">Tahun:</strong> {{ doc.year }}
              <template v-if="doc.publishedDate"> &middot; Terbit {{ doc.publishedDate }}</template>
            </div>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <button
              type="button"
              @click="copyCitation(doc)"
              class="px-3.5 py-2 rounded-full bg-[#F9FBF6] hover:bg-[#F4FCE3] text-[#111C10] font-semibold transition-colors cursor-pointer"
            >
              {{ copiedDocId === doc.id ? 'Tersalin ✓' : 'Sitasi' }}
            </button>
            <a
              v-if="doc.url"
              :href="doc.url"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] font-bold transition-colors"
            >
              <span>Sumber Asli</span>
              <span>&nearr;</span>
            </a>
          </div>
        </div>
      </article>
    </div>

    <div v-else class="bg-white rounded-[24px] p-6 shadow-[0_10px_28px_rgba(20,38,8,0.04)] text-sm text-[#5A6B58]">
      Tidak ada dokumen yang sesuai filter atau belum tersedia arsip referensi tambahan untuk {{ wkpName }}.
    </div>
  </div>
</template>
