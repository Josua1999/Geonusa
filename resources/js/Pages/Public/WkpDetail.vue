<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import WkpTimelineSection from '@/Components/Wkp/WkpTimelineSection.vue'
import WkpGeoscienceMapSection from '@/Components/Wkp/WkpGeoscienceMapSection.vue'
import WkpDocumentsRepository from '@/Components/Wkp/WkpDocumentsRepository.vue'
import { formatCoord, formatIdNumber, resolveVerificationMeta, safeExternalUrl } from '@/utils/wkpVerification'

const props = defineProps<{
  wkp: any
}>()

const sectionsNav = [
  { id: 'profil-wkp', num: '01', label: 'Profil Wilayah Kerja' },
  { id: 'sejarah-pengembangan', num: '02', label: 'Sejarah & Pengembangan' },
  { id: 'wilayah-geosains', num: '03', label: 'Wilayah & Geosains' },
  { id: 'pengusahaan-infrastruktur', num: '04', label: 'Pengusahaan & Infrastruktur' },
  { id: 'masyarakat-lingkungan', num: '05', label: 'Masyarakat & Lingkungan' },
  { id: 'keterbukaan-informasi', num: '06', label: 'Keterbukaan Informasi' },
]

const activeSectionId = ref('profil-wkp')
const showAllVillages = ref(false)
const copiedHeroCoord = ref(false)
const activeGeoAspect = ref<'all' | 'geology' | 'tectonic' | 'reservoir' | 'survey'>('all')
const activeUnitBlock = ref<string>('all')
const activeWellType = ref<'all' | 'exploration' | 'production' | 'injection'>('all')
const unitDisplayMode = ref<'cards' | 'table'>('cards')
const selectedProdYear = ref<number>(2025)
const activeEnvAspect = ref<'water' | 'air' | 'waste' | 'biodiversity' | 'public'>('water')
const is3dFullscreen = ref(false)
const showFloatingQuickDock = ref(false)
let navObserver: IntersectionObserver | null = null

const mapTabParamToSectionId = (param: string | null): string | null => {
  if (!param) return null
  const map: Record<string, string> = {
    overview: 'profil-wkp',
    timeline: 'sejarah-pengembangan',
    history: 'sejarah-pengembangan',
    region: 'wilayah-geosains',
    geographic: 'wilayah-geosains',
    geoscience: 'wilayah-geosains',
    exploration: 'wilayah-geosains',
    facilities: 'pengusahaan-infrastruktur',
    wells: 'pengusahaan-infrastruktur',
    infrastructure: 'pengusahaan-infrastruktur',
    power_plants: 'pengusahaan-infrastruktur',
    society: 'masyarakat-lingkungan',
    community: 'masyarakat-lingkungan',
    csr: 'masyarakat-lingkungan',
    environment: 'masyarakat-lingkungan',
    research: 'keterbukaan-informasi',
    documents: 'keterbukaan-informasi',
  }
  return map[param] || null
}

const scrollToSection = (id: string) => {
  activeSectionId.value = id
  if (id === 'profil-wkp') {
    const dockEl = document.getElementById('wkp-section-dock')
    if (dockEl) {
      const y = dockEl.getBoundingClientRect().top + window.scrollY - 82
      window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' })
      return
    }
  }
  const el = document.getElementById(id)
  if (!el) return
  const y = el.getBoundingClientRect().top + window.scrollY - 90
  window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' })
}

const scrollToTop = () => {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const jumpToDocument = (slug: string) => {
  const docEl = document.getElementById(`doc-ref-${slug}`)
  if (docEl) {
    docEl.scrollIntoView({ behavior: 'smooth', block: 'center' })
    return
  }
  scrollToSection('keterbukaan-informasi')
}

const shortHeroName = (name: string): string => {
  const raw = String(name || '').trim()
  const m = raw.match(/^(.*?)\s*\(([^)]+)\)\s*$/)
  if (m) {
    const base = m[1].trim()
    const inner = m[2].trim()
    if (base.toLowerCase().includes(inner.toLowerCase())) return base.replace(/\s*-\s*/g, ' – ')
    return inner.replace(/^WKP\s+/i, '').replace(/\s*-\s*/g, ' – ').trim()
  }
  return raw.replace(/^WKP\s+/i, '').replace(/\s*-\s*/g, ' – ').trim()
}

const heroDisplayTitle = computed(() => shortHeroName(props.wkp.name || '') || 'Nusantara')

const fullName = computed(() => {
  const name = String(props.wkp.name || '').trim()
  if (/^wilayah kerja/i.test(name)) return name
  return /^wkp\b/i.test(name) ? name.replace(/^wkp\s+/i, 'Wilayah Kerja Panas Bumi ') : `Wilayah Kerja Panas Bumi ${name}`
})

const heroWordmarkClass = computed(() => {
  const len = heroDisplayTitle.value.length
  if (len <= 8) return 'text-[17vw] sm:text-[14.5vw] lg:text-[154px]'
  if (len <= 14) return 'text-[12.5vw] sm:text-[11vw] lg:text-[122px]'
  if (len <= 20) return 'text-[9.5vw] sm:text-[8.5vw] lg:text-[96px]'
  return 'text-[7.8vw] sm:text-[6.8vw] lg:text-[78px]'
})

const statusLabel = computed(() => {
  const map: Record<string, string> = {
    operation: 'Operasi Komersial',
    construction: 'Konstruksi Pembangkit',
    development: 'Pengembangan Lapangan',
    exploration: 'Eksplorasi Aktif',
    feasibility_study: 'Studi Kelayakan',
    preliminary_survey: 'Survei Pendahuluan',
    identification: 'Penetapan & Penawaran',
    inactive: 'Tidak Aktif',
  }
  return map[props.wkp.development_status] || props.wkp.development_status_label || 'Aktif'
})

const formatDateId = (raw: string | null | undefined): string => {
  if (!raw) return 'Data belum tersedia'
  const d = new Date(raw)
  if (isNaN(d.getTime())) return String(raw)
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(d)
}

const formatYear = (raw: string | null | undefined): string => {
  if (!raw) return '—'
  const d = new Date(raw)
  return isNaN(d.getTime()) ? String(raw) : String(d.getFullYear())
}

const formatIdr = (val: number | string | null | undefined): string => {
  if (!val) return 'Tidak dipublikasikan'
  const num = Number(val)
  if (isNaN(num)) return 'Tidak dipublikasikan'
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num)
}

const copyCoordText = async () => {
  const txt = `${formatCoord(props.wkp.latitude, true)}, ${formatCoord(props.wkp.longitude, false)}`
  if (typeof navigator === 'undefined' || !navigator.clipboard) return
  try {
    await navigator.clipboard.writeText(txt)
    copiedHeroCoord.value = true
    setTimeout(() => { copiedHeroCoord.value = false }, 1600)
  } catch {}
}

const allUnits = computed(() => {
  const units: any[] = []
  ;(props.wkp.power_plants || []).forEach((plant: any) => {
    if (Array.isArray(plant.units) && plant.units.length > 0) {
      plant.units.forEach((u: any) => {
        units.push({
          ...u,
          plantName: plant.name,
          plantType: u.type || plant.type,
        })
      })
    } else {
      units.push({
        id: `plant-${plant.id}`,
        name: plant.name,
        capacity_mw: plant.installed_capacity_mw,
        type: plant.type,
        status: plant.status,
        commercial_operation_date: plant.commercial_operation_date,
        location_name: `${props.wkp.regency || props.wkp.province}`,
        owner_name: props.wkp.operator?.name || props.wkp.developer?.name || 'Pengelola PLTP',
      })
    }
  })
  return units.sort((a, b) => (Number(a.unit_number) || 999) - (Number(b.unit_number) || 999))
})

const unitBlockOptions = computed(() => {
  const blocks = Array.from(new Set(allUnits.value.map((u) => u.location_name).filter(Boolean)))
  return blocks.length > 1 ? blocks : []
})

const filteredUnits = computed(() => {
  if (activeUnitBlock.value === 'all' || unitBlockOptions.value.length === 0) return allUnits.value
  return allUnits.value.filter((u) => u.location_name === activeUnitBlock.value)
})

const commercialOperationalMw = computed(() => {
  if (allUnits.value.length > 0) {
    return allUnits.value
      .filter((u) => u.status === 'operational' && u.type !== 'binary')
      .reduce((sum, u) => sum + (Number(u.capacity_mw) || 0), 0)
  }
  return (props.wkp.power_plants || [])
    .filter((p: any) => p.status === 'operational')
    .reduce((sum: number, p: any) => sum + (Number(p.installed_capacity_mw) || 0), 0)
})

const ownUseBinaryMw = computed(() =>
  allUnits.value
    .filter((u) => u.status === 'operational' && u.type === 'binary')
    .reduce((sum, u) => sum + (Number(u.capacity_mw) || 0), 0)
)

const expansionPlannedMw = computed(() =>
  (props.wkp.projects || []).reduce((sum: number, pr: any) => sum + (Number(pr.capacity_mw) || 0), 0)
)

const villageList = computed<string[]>(() => {
  const raw = props.wkp.community_profile?.nearby_villages
  if (!raw) return []
  if (Array.isArray(raw)) return raw.filter(Boolean)
  if (typeof raw === 'string') {
    try {
      const parsed = JSON.parse(raw)
      if (Array.isArray(parsed)) return parsed.filter(Boolean)
    } catch {
      return raw.split(',').map((s) => s.trim()).filter(Boolean)
    }
  }
  return []
})

const primaryIndicators = computed(() => {
  const items: { label: string; value: string; unit?: string; sub: string; featured?: boolean; targetSection?: string }[] = []

  items.push({
    label: 'Status Pengembangan',
    value: statusLabel.value,
    sub: props.wkp.concession_scheme || props.wkp.project_phase || 'Wilayah Kerja Nasional',
    featured: true,
    targetSection: 'sejarah-pengembangan',
  })

  if (commercialOperationalMw.value > 0) {
    items.push({
      label: 'Kapasitas Beroperasi',
      value: formatIdNumber(commercialOperationalMw.value, 1),
      unit: 'MW',
      sub: `${allUnits.value.length} unit tercatat${ownUseBinaryMw.value > 0 ? ` (+${formatIdNumber(ownUseBinaryMw.value, 1)} MW internal)` : ''}`,
      targetSection: 'pengusahaan-infrastruktur',
    })
  } else {
    items.push({
      label: 'Estimasi Potensi (ESDM)',
      value: props.wkp.estimated_potential_mwe ? formatIdNumber(props.wkp.estimated_potential_mwe, 1) : 'Data belum tersedia',
      unit: props.wkp.estimated_potential_mwe ? 'MWe' : '',
      sub: 'Neraca Sumber Daya Nasional',
      targetSection: 'wilayah-geosains',
    })
  }

  items.push({
    label: 'Potensi / Cadangan Teruji',
    value: props.wkp.proven_potential_mwe ? formatIdNumber(props.wkp.proven_potential_mwe, 1) : 'Data belum tersedia',
    unit: props.wkp.proven_potential_mwe ? 'MWe' : '',
    sub: props.wkp.resource_classification_standard || 'Basis Data Ditjen EBTKE',
    targetSection: 'wilayah-geosains',
  })

  if (expansionPlannedMw.value > 0 || props.wkp.projects?.length > 0) {
    items.push({
      label: 'Proyek Direncanakan',
      value: expansionPlannedMw.value > 0 ? formatIdNumber(expansionPlannedMw.value, 1) : `${props.wkp.projects.length} Proyek`,
      unit: expansionPlannedMw.value > 0 ? 'MW' : '',
      sub: 'Terpisah dari MW beroperasi',
      targetSection: 'pengusahaan-infrastruktur',
    })
  }

  items.push({
    label: 'Luas Wilayah Kerja',
    value: props.wkp.area_km2 ? formatIdNumber(props.wkp.area_km2, 0) : 'Data belum tersedia',
    unit: props.wkp.area_km2 ? 'km²' : '',
    sub: props.wkp.legal_basis || 'Penetapan Konsesi WKP',
    targetSection: 'wilayah-geosains',
  })

  return items.slice(0, 5)
})

const resourceMatrixRows = computed(() => {
  const rows = [
    { key: 'Sumber Daya Spekulatif', tier: 'Tahap 1', value: props.wkp.speculative_resource_mwe, note: 'Studi regional & literatur awal' },
    { key: 'Sumber Daya Hipotetis', tier: 'Tahap 2', value: props.wkp.hypothetical_resource_mwe, note: 'Survei pendahuluan geologi, geokimia, geofisika' },
    { key: 'Cadangan Mungkin (Possible)', tier: 'Tahap 3', value: props.wkp.possible_reserve_mwe, note: 'Survei 3G rinci & indikator kelayakan awal' },
    { key: 'Cadangan Terduga (Probable)', tier: 'Tahap 4', value: props.wkp.probable_reserve_mwe, note: 'Sumur eksplorasi & studi prakelayakan' },
    { key: 'Cadangan Terbukti (Proven)', tier: 'Tahap 5', value: props.wkp.proven_reserve_mwe ?? props.wkp.proven_potential_mwe, note: 'Teruji sumur delineasi & studi kelayakan penuh' },
    { key: 'Potensi Ekspansi Tambahan', tier: 'Ekspansi', value: props.wkp.expansion_potential_mwe, note: 'Proyek lanjutan (terpisah dari MW terpasang)' },
  ]
  const maxVal = Math.max(...rows.map((r) => Number(r.value) || 0), 1)
  return rows.map((r) => ({
    ...r,
    pct: r.value ? Math.max(12, Math.round(((Number(r.value) || 0) / maxVal) * 100)) : 0,
  }))
})

const geology = computed(() => props.wkp.geology_profile || {})
const geologyCards = computed(() => [
  {
    aspect: 'geology',
    title: 'Geologi Regional & Vulkanologi',
    body: geology.value.regional_geology || 'Data belum tersedia',
    extra: geology.value.volcanology || '',
  },
  {
    aspect: 'tectonic',
    title: 'Tektonik & Struktur Sesar',
    body: geology.value.tectonics || 'Data belum tersedia',
    extra: geology.value.fault_system || '',
  },
  {
    aspect: 'reservoir',
    title: 'Sistem Hidrotermal & Reservoir',
    highlight: props.wkp.reservoir_type || '',
    body: geology.value.hydrothermal_system || geology.value.reservoir_details || 'Data karakteristik rinci belum tersedia.',
    extra: geology.value.reservoir_details && geology.value.hydrothermal_system ? geology.value.reservoir_details : '',
  },
  {
    aspect: 'survey',
    title: 'Survei Geokimia & Fluida',
    body: geology.value.geochemistry_notes || 'Data hasil survei geokimia rinci belum tersedia.',
    extra: '',
  },
  {
    aspect: 'survey',
    title: 'Survei Geofisika & Eksplorasi',
    body: geology.value.geophysics_notes || 'Data rinci survei geofisika lapangan belum tersedia.',
    extra: geology.value.source ? `Sumber: ${geology.value.source}` : '',
    span2: true,
  },
])

const visibleGeoCards = computed(() =>
  activeGeoAspect.value === 'all' ? geologyCards.value : geologyCards.value.filter((c) => c.aspect === activeGeoAspect.value)
)

const production = computed(() => props.wkp.production_profile || {})
const maxYearlyGwh = computed(() => {
  const list = production.value?.yearly_totals || []
  return Math.max(...list.map((y: any) => Number(y.total_gwh) || 0), 1)
})

const productionUnitValue = (row: any): number | null => {
  if (selectedProdYear.value === 2023) return row.y2023 ?? null
  if (selectedProdYear.value === 2024) return row.y2024 ?? null
  return row.y2025 ?? null
}

const maxUnitProdInYear = computed(() => {
  const rows = production.value?.unit_breakdown || []
  return Math.max(...rows.map((r: any) => Number(productionUnitValue(r)) || 0), 1)
})

const wellStats = computed(() => {
  const list = props.wkp.wells || []
  return {
    total: list.length,
    exploration: list.filter((w: any) => w.well_type === 'exploration').length,
    production: list.filter((w: any) => w.well_type === 'production').length,
    injection: list.filter((w: any) => w.well_type === 'injection').length,
  }
})

const filteredWells = computed(() => {
  const list = props.wkp.wells || []
  if (activeWellType.value === 'all') return list
  return list.filter((w: any) => w.well_type === activeWellType.value)
})

const selectPlantForUnitFilter = (plant: any) => {
  const sampleLoc = plant?.units?.[0]?.location_name
  if (sampleLoc && unitBlockOptions.value.includes(sampleLoc)) {
    activeUnitBlock.value = activeUnitBlock.value === sampleLoc ? 'all' : sampleLoc
  } else {
    activeUnitBlock.value = 'all'
  }
}

const plantTechLabel = (t?: string | null): string => {
  const map: Record<string, string> = {
    dry_steam: 'Dry Steam',
    single_flash: 'Single Flash Condensing',
    double_flash: 'Double Flash',
    binary: 'Binary Cycle (ORC)',
    combined_cycle: 'Combined Cycle',
  }
  return map[String(t || '').toLowerCase()] || 'Pembangkit Panas Bumi'
}

const projectStageLabel = (s?: string | null): string => {
  const map: Record<string, string> = {
    study: 'Tahap Studi / RFP',
    exploration: 'Tahap Eksplorasi / Simulasi Reservoir',
    drilling: 'Tahap Pengeboran',
    construction: 'Tahap Konstruksi',
    planned: 'Direncanakan',
    operational: 'Beroperasi',
  }
  return map[String(s || '').toLowerCase()] || (s || 'Dalam Kajian')
}

const wellTypeBadge = (t?: string | null): string => {
  const map: Record<string, string> = {
    exploration: 'Eksplorasi',
    production: 'Produksi',
    injection: 'Injeksi',
    monitoring: 'Pemantauan',
  }
  return map[String(t || '').toLowerCase()] || 'Sumur'
}

const manifestationLabel = (t?: string | null): string => {
  const map: Record<string, string> = {
    hot_spring: 'Mata Air Panas',
    fumarole: 'Fumarol',
    solfatara: 'Solfatara',
    mud_pool: 'Kawah Lumpur',
    steaming_ground: 'Tanah Beruap',
    crater_lake: 'Danau Kawah',
  }
  return map[String(t || '').toLowerCase()] || 'Manifestasi Termal'
}

const envRecord = computed(() => props.wkp.environmental_records?.[0] || null)
const envTabs = computed(() => {
  const r = envRecord.value
  if (!r) return []
  return [
    {
      key: 'water' as const,
      label: 'Air & Reinjeksi',
      title: 'Pengelolaan Air & Sistem Reinjeksi',
      text: r.water_management || 'Data pengelolaan air belum tersedia.',
      sub: r.environmental_baseline || '',
    },
    {
      key: 'air' as const,
      label: 'Udara H₂S & Kebisingan',
      title: 'Pemantauan Kualitas Udara & Kebisingan',
      text: r.air_quality_monitoring || 'Data pemantauan kualitas udara belum dipublikasikan.',
      sub: r.noise_monitoring || '',
    },
    {
      key: 'waste' as const,
      label: 'Limbah & Fluida',
      title: 'Pengelolaan Fluida Panas Bumi & Limbah',
      text: r.geothermal_fluid_management || r.waste_management || 'Data belum tersedia.',
      sub: r.waste_management && r.geothermal_fluid_management ? r.waste_management : '',
    },
    {
      key: 'biodiversity' as const,
      label: 'Keanekaragaman Hayati',
      title: 'Konservasi Flora, Fauna & Rehabilitasi Lahan',
      text: r.biodiversity_conservation || 'Data belum tersedia.',
      sub: r.land_rehabilitation || r.land_use_and_zoning || '',
    },
    {
      key: 'public' as const,
      label: 'Keterbukaan & Pengaduan',
      title: 'Keterbukaan Informasi & Saluran Pengaduan Masyarakat',
      text: r.public_monitoring_access || 'Ringkasan tersedia pada laporan tahunan perusahaan.',
      sub: r.public_grievance_followup || props.wkp.community_profile?.grievance_channel || '',
    },
  ]
})

const currentEnvTab = computed(
  () => envTabs.value.find((t) => t.key === activeEnvAspect.value) || envTabs.value[0] || null
)

const has3dSurfaceModel = computed(() => {
  const slug = String(props.wkp?.slug || '').toLowerCase()
  return slug.includes('lahendong')
})
const pltp3dSrc = '/pltp-3d/'

const hasEngineeringSectionData = computed(
  () =>
    allUnits.value.length > 0
    || (props.wkp.fields || []).length > 0
    || (props.wkp.wells || []).length > 0
    || (props.wkp.projects || []).length > 0
    || (production.value?.yearly_totals || []).length > 0
    || Boolean(props.wkp.developer || props.wkp.permit_holder)
)

const hasSocietyEnvironmentData = computed(
  () =>
    Boolean(props.wkp.community_profile)
    || (props.wkp.csr_programs || []).length > 0
    || (props.wkp.environmental_records || []).length > 0
)

const onKeyDown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && is3dFullscreen.value) {
    is3dFullscreen.value = false
  }
}

const onWindowScroll = () => {
  if (typeof window === 'undefined') return
  showFloatingQuickDock.value = window.scrollY > 560
}

onMounted(() => {
  window.addEventListener('keydown', onKeyDown)
  window.addEventListener('scroll', onWindowScroll, { passive: true })
  onWindowScroll()

  const list = production.value?.yearly_totals || []
  if (list.length > 0) {
    selectedProdYear.value = Number(list[list.length - 1].year) || 2025
  }

  if (typeof window !== 'undefined') {
    const target = mapTabParamToSectionId(new URLSearchParams(window.location.search).get('tab'))
    if (target) {
      setTimeout(() => scrollToSection(target), 160)
    }
  }

  if (typeof IntersectionObserver !== 'undefined') {
    navObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            activeSectionId.value = entry.target.id
          }
        })
      },
      { rootMargin: '-25% 0px -60% 0px' }
    )
    sectionsNav.forEach((s) => {
      const el = document.getElementById(s.id)
      if (el) navObserver?.observe(el)
    })
  }
})

onUnmounted(() => {
  window.removeEventListener('keydown', onKeyDown)
  window.removeEventListener('scroll', onWindowScroll)
  navObserver?.disconnect()
})
</script>

<template>
  <Head :title="`${fullName} — Intelijen WKP GEONUSA`" />

  <PublicLayout>
    <!-- ═══════════════════════════════════════════════════════════════════════
         SECTION 1: FULL-BLEED WKP HERO SECTION (Matched 100% to GEONUSA Hero Theme)
         ═══════════════════════════════════════════════════════════════════════ -->
    <section
      class="relative h-[100dvh] min-h-[640px] max-h-[960px] w-full flex flex-col items-center justify-center overflow-hidden bg-[#0A261E] text-white select-none"
    >
      <!-- Layer 0: Full-Bleed Authentic WKP Photograph or Atmospheric Volcanic Contours -->
      <div class="absolute inset-0 z-0">
        <img
          v-if="wkp.image_url"
          :src="wkp.image_url"
          :alt="wkp.image_caption || fullName"
          class="w-full h-full object-cover object-center transition-transform duration-700 ease-out"
        />
        <div
          v-else
          class="relative w-full h-full bg-gradient-to-br from-[#071D15] via-[#0F3523] to-[#1D542E]"
        >
          <div class="absolute -top-24 -right-24 w-[620px] h-[620px] rounded-full bg-[#C9F330]/12 blur-3xl pointer-events-none"></div>
          <div class="absolute -bottom-32 -left-24 w-[520px] h-[520px] rounded-full bg-emerald-400/10 blur-3xl pointer-events-none"></div>
          <svg
            class="absolute inset-0 w-full h-full text-[#C9F330]/[0.08] pointer-events-none"
            viewBox="0 0 1200 720"
            fill="none"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
          >
            <circle cx="600" cy="400" r="140" stroke="currentColor" stroke-width="1.4" />
            <circle cx="600" cy="400" r="240" stroke="currentColor" stroke-width="1.2" />
            <circle cx="600" cy="400" r="350" stroke="currentColor" stroke-width="1.1" />
            <circle cx="600" cy="400" r="470" stroke="currentColor" stroke-width="1" />
            <circle cx="600" cy="400" r="600" stroke="currentColor" stroke-width="0.9" />
          </svg>
        </div>
      </div>

      <!-- Center Title Wordmark Only (All Details Placed Below Hero) -->
      <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col items-center justify-center py-4 text-center pointer-events-none">
        <h1
          :class="[
            heroWordmarkClass,
            'font-hero-wordmark font-bold text-white tracking-[-0.045em] leading-[0.92] select-none drop-shadow-[0_6px_34px_rgba(6,21,16,0.52)]'
          ]"
        >
          <span
            v-for="(word, wIdx) in heroDisplayTitle.split(' ')"
            :key="wIdx"
            class="inline-block whitespace-nowrap"
          >
            <span
              v-for="(char, cIdx) in word.split('')"
              :key="cIdx"
              class="inline-block pointer-events-auto transition-colors duration-200 ease-out cursor-pointer hover:text-[#C9F330]"
            >{{ char }}</span>
            <span v-if="wIdx < heroDisplayTitle.split(' ').length - 1">&nbsp;</span>
          </span>
        </h1>
      </div>

      <!-- Subtle Feathered Glass-Mist Seam Blending Into #F9FBF6 Page Canvas -->
      <div class="absolute inset-x-0 bottom-0 z-20 pointer-events-none overflow-hidden h-14 sm:h-16 md:h-20">
        <div
          class="absolute inset-0"
          style="backdrop-filter: blur(8px) saturate(130%); -webkit-backdrop-filter: blur(8px) saturate(130%); mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%); -webkit-mask-image: linear-gradient(to bottom, transparent 0%, transparent 40%, rgba(0,0,0,0.25) 70%, black 100%);"
        ></div>
        <div
          class="absolute inset-0"
          style="background: linear-gradient(to bottom, transparent 0%, transparent 45%, rgba(249,251,246,0.45) 75%, #F9FBF6 100%);"
        ></div>
      </div>
    </section>

    <!-- ═══════════════════════════════════════════════════════════════════════
         6-SECTION GEONUSA NAVIGATION DOCK
         ═══════════════════════════════════════════════════════════════════════ -->
    <div id="wkp-section-dock" class="bg-[#F9FBF6] pt-6 pb-2 px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto bg-white rounded-2xl p-2 shadow-[0_10px_28px_rgba(20,38,8,0.045)]">
        <nav aria-label="Navigasi Intelijen WKP" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
          <button
            v-for="item in sectionsNav"
            :key="item.id"
            type="button"
            @click="scrollToSection(item.id)"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-200 cursor-pointer shrink-0 lg:flex-1 lg:justify-center"
            :class="activeSectionId === item.id
              ? 'bg-[#C9F330] text-[#142608] shadow-xs'
              : 'text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
          >
            <span class="font-mono text-[11px]" :class="activeSectionId === item.id ? 'text-[#142608]' : 'text-[#5C9A11]'">{{ item.num }}</span>
            <span>{{ item.label }}</span>
          </button>
        </nav>
      </div>
    </div>

    <div class="bg-[#F9FBF6] text-[#111C10]">

      <!-- ═══════════════════════════════════════════════════════════════════
           BAGIAN 01 — PROFIL WILAYAH KERJA
           ═══════════════════════════════════════════════════════════════════ -->
      <section id="profil-wkp" class="py-12 sm:py-16 px-4 sm:px-6 lg:px-8 scroll-mt-24">
        <div class="max-w-7xl mx-auto space-y-8">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
              <span class="font-mono text-xs font-bold text-[#5C9A11] uppercase tracking-wider">Bagian 01 &middot; Identitas &amp; Ringkasan Konsesi</span>
              <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
                Profil <span class="text-[#5C9A11]">Wilayah Kerja</span>
              </h2>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
              <span
                class="px-3 py-1 rounded-full text-[11px] font-bold border"
                :class="resolveVerificationMeta(wkp.verification_status).badgeClass"
              >
                {{ resolveVerificationMeta(wkp.verification_status).label }}
              </span>
              <span v-if="wkp.source_date" class="text-xs font-mono text-[#6D827A]">
                Pemutakhiran: {{ formatDateId(wkp.source_date) }}
              </span>
            </div>
          </div>

          <!-- 4–5 Primary Elevated Indicators -->
          <div
            class="grid grid-cols-1 sm:grid-cols-2 gap-4"
            :class="primaryIndicators.length >= 5 ? 'lg:grid-cols-5' : 'lg:grid-cols-4'"
          >
            <button
              v-for="kpi in primaryIndicators"
              :key="kpi.label"
              type="button"
              @click="kpi.targetSection && scrollToSection(kpi.targetSection)"
              class="rounded-[24px] p-5 text-left flex flex-col justify-between gap-2.5 transition-all duration-300 hover:-translate-y-0.5 cursor-pointer group"
              :class="kpi.featured
                ? 'bg-[#142608] text-white shadow-[0_16px_38px_rgba(20,38,8,0.18)]'
                : 'bg-white shadow-[0_12px_30px_rgba(20,38,8,0.045)] hover:shadow-[0_18px_40px_rgba(20,38,8,0.08)]'"
            >
              <div class="flex items-center justify-between gap-2 w-full">
                <span class="text-[11px] font-semibold uppercase tracking-wider" :class="kpi.featured ? 'text-[#C9F330]' : 'text-[#5C9A11]'">
                  {{ kpi.label }}
                </span>
                <span
                  class="text-[11px] opacity-40 group-hover:opacity-100 transition-opacity"
                  :class="kpi.featured ? 'text-[#C9F330]' : 'text-[#5C9A11]'"
                >&darr;</span>
              </div>
              <div class="flex items-baseline gap-1.5">
                <span class="font-display text-2xl font-bold tabular-nums leading-tight" :class="kpi.featured ? 'text-white' : 'text-[#111C10]'">
                  {{ kpi.value }}
                </span>
                <span v-if="kpi.unit" class="text-xs font-bold" :class="kpi.featured ? 'text-[#C9F330]' : 'text-[#5C9A11]'">
                  {{ kpi.unit }}
                </span>
              </div>
              <p class="text-[11px] leading-snug" :class="kpi.featured ? 'text-white/75' : 'text-[#6D827A]'">
                {{ kpi.sub }}
              </p>
            </button>
          </div>

          <!-- A. Identity + B. Concession Management + D. Summary -->
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-7 bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_14px_38px_rgba(20,38,8,0.045)] flex flex-col justify-between gap-6">
              <div class="space-y-4">
                <h3 class="font-display text-lg font-bold text-[#111C10]">A. Identitas Resmi Wilayah Kerja</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-xs sm:text-sm pt-1">
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Nama Resmi WKP</dt>
                    <dd class="font-semibold text-[#111C10] mt-0.5">{{ fullName }}</dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Kode Identifikasi Resmi</dt>
                    <dd class="font-mono font-semibold text-[#5C9A11] mt-0.5">{{ wkp.code || 'Data belum tersedia' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Provinsi</dt>
                    <dd class="font-medium text-[#111C10] mt-0.5">{{ wkp.province }}</dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Kabupaten / Kota</dt>
                    <dd class="font-medium text-[#111C10] mt-0.5">{{ wkp.regency || 'Data belum tersedia' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Koordinat Geografis (WGS 84)</dt>
                    <dd class="mt-0.5 flex items-center gap-2">
                      <span class="font-mono text-xs text-[#111C10]">
                        {{ formatCoord(wkp.latitude, true) }}, {{ formatCoord(wkp.longitude, false) }}
                      </span>
                      <button
                        type="button"
                        @click="copyCoordText"
                        class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] hover:bg-[#C9F330] transition-colors cursor-pointer"
                      >
                        {{ copiedHeroCoord ? 'Tersalin ✓' : 'Salin' }}
                      </button>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Luas Wilayah Kerja</dt>
                    <dd class="font-semibold text-[#111C10] mt-0.5">
                      {{ wkp.area_km2 ? `${formatIdNumber(wkp.area_km2, 0)} km²` : 'Data belum tersedia' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Dasar Hukum Penetapan</dt>
                    <dd class="font-medium text-[#111C10] mt-0.5">{{ wkp.legal_basis || 'Data belum tersedia' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[11px] text-[#6D827A]">Tanggal Penetapan</dt>
                    <dd class="font-medium text-[#111C10] mt-0.5">{{ formatDateId(wkp.designation_date) }}</dd>
                  </div>
                </dl>
              </div>

              <div v-if="wkp.description" class="pt-5 border-t border-[#EFF3EA] space-y-2">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#5C9A11]">Ringkasan Wilayah Kerja</h4>
                <p class="text-xs sm:text-sm text-[#4A5E56] leading-relaxed">{{ wkp.description }}</p>
              </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_14px_38px_rgba(20,38,8,0.045)] flex flex-col justify-between gap-6">
              <div class="space-y-4">
                <h3 class="font-display text-lg font-bold text-[#111C10]">B. Hak Pengusahaan &amp; Pengelola</h3>
                <dl class="space-y-3 text-xs sm:text-sm">
                  <div class="p-4 rounded-2xl bg-[#F4FCE3]">
                    <dt class="text-[11px] text-[#4D7C0F] font-semibold">Pemegang Izin / Kuasa Pengusahaan</dt>
                    <dd class="font-bold text-[#111C10] mt-0.5">
                      {{ wkp.permit_holder || wkp.developer?.name || 'Ditjen EBTKE Kementerian ESDM' }}
                    </dd>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                      <dt class="text-[11px] text-[#6D827A]">Pengembang (Developer)</dt>
                      <dd class="font-semibold text-[#111C10] mt-0.5">{{ wkp.developer?.name || 'Belum ditetapkan' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                      <dt class="text-[11px] text-[#6D827A]">Operator Lapangan</dt>
                      <dd class="font-semibold text-[#111C10] mt-0.5">{{ wkp.operator?.name || wkp.developer?.name || 'Belum ditetapkan' }}</dd>
                    </div>
                  </div>
                  <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                    <dt class="text-[11px] text-[#6D827A]">Mitra &amp; Kolaborasi Pembangkit</dt>
                    <dd class="text-xs text-[#111C10] mt-0.5 leading-relaxed">
                      {{ wkp.partners_info || 'Data belum tersedia' }}
                    </dd>
                  </div>
                  <div class="grid grid-cols-2 gap-3 pt-1">
                    <div>
                      <dt class="text-[11px] text-[#6D827A]">Skema Pengusahaan</dt>
                      <dd class="text-xs font-semibold text-[#111C10] mt-0.5">{{ wkp.concession_scheme || wkp.project_phase || 'Data belum tersedia' }}</dd>
                    </div>
                    <div>
                      <dt class="text-[11px] text-[#6D827A]">Status Terkini</dt>
                      <dd class="text-xs font-bold text-[#5C9A11] mt-0.5">{{ statusLabel }}</dd>
                    </div>
                  </div>
                </dl>
              </div>

              <div class="pt-4 border-t border-[#EFF3EA] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6D827A]">
                <span>Sumber: {{ wkp.data_source?.name || 'Ditjen EBTKE ESDM' }}</span>
                <a
                  v-if="safeExternalUrl(wkp.source_url)"
                  :href="safeExternalUrl(wkp.source_url)!"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="font-semibold text-[#5C9A11] hover:underline"
                >
                  Tautan Sumber ESDM &nearr;
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ═══════════════════════════════════════════════════════════════════
           BAGIAN 02 — SEJARAH DAN PERJALANAN PENGEMBANGAN
           ═══════════════════════════════════════════════════════════════════ -->
      <section id="sejarah-pengembangan" class="py-12 sm:py-16 px-4 sm:px-6 lg:px-8 scroll-mt-24">
        <div class="max-w-7xl mx-auto space-y-6">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
              <span class="font-mono text-xs font-bold text-[#5C9A11] uppercase tracking-wider">Bagian 02 &middot; Kronologi Berbasis Sumber Primer</span>
              <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
                Sejarah &amp; <span class="text-[#5C9A11]">Pengembangan</span>
              </h2>
            </div>
            <p class="text-xs sm:text-sm text-[#5A6B58] max-w-md leading-relaxed">
              Pilih tahun pada lintasan kronologi atau filter fase untuk menelusuri tonggak pengembangan beserta dokumen sumbernya.
            </p>
          </div>

          <WkpTimelineSection
            :wkp-name="heroDisplayTitle"
            :events="wkp.timeline_events || []"
            @jump-to-document="jumpToDocument"
          />
        </div>
      </section>

      <!-- ═══════════════════════════════════════════════════════════════════
           BAGIAN 03 — WILAYAH DAN KONDISI GEOSAINS
           ═══════════════════════════════════════════════════════════════════ -->
      <section id="wilayah-geosains" class="py-12 sm:py-16 px-4 sm:px-6 lg:px-8 scroll-mt-24">
        <div class="max-w-7xl mx-auto space-y-10">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
              <span class="font-mono text-xs font-bold text-[#5C9A11] uppercase tracking-wider">Bagian 03 &middot; Geospasial, Geologi &amp; Sumber Daya</span>
              <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
                Wilayah &amp; <span class="text-[#5C9A11]">Kondisi Geosains</span>
              </h2>
            </div>
            <p class="text-xs sm:text-sm text-[#5A6B58] max-w-md leading-relaxed">
              Aktifkan lapisan GIS, klik objek pada peta untuk melihat detailnya, serta tinjau pemisahan klasifikasi cadangan SNI.
            </p>
          </div>

          <WkpGeoscienceMapSection :wkp="wkp" />

          <div class="space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <h3 class="font-display text-xl font-bold text-[#111C10]">B. Kondisi Geologi, Vulkanologi &amp; Reservoir</h3>
                <span
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                  :class="resolveVerificationMeta(geology.verification_status || 'scientific_publication').badgeClass"
                >
                  {{ resolveVerificationMeta(geology.verification_status || 'scientific_publication').label }}
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-1.5">
                <button
                  v-for="tab in [
                    { key: 'all', label: 'Semua' },
                    { key: 'geology', label: 'Vulkanologi' },
                    { key: 'tectonic', label: 'Tektonik & Sesar' },
                    { key: 'reservoir', label: 'Reservoir' },
                    { key: 'survey', label: 'Survei 3G' },
                  ]"
                  :key="tab.key"
                  type="button"
                  @click="activeGeoAspect = tab.key as any"
                  class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                  :class="activeGeoAspect === tab.key
                    ? 'bg-[#C9F330] text-[#142608]'
                    : 'bg-white text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
                >
                  {{ tab.label }}
                </button>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <div
                v-for="card in visibleGeoCards"
                :key="card.title"
                class="bg-white rounded-[24px] p-5 shadow-[0_10px_28px_rgba(20,38,8,0.04)] space-y-2"
                :class="card.span2 && activeGeoAspect === 'all' ? 'md:col-span-2' : ''"
              >
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#5C9A11]">{{ card.title }}</span>
                <p v-if="card.highlight" class="text-xs font-bold text-[#111C10]">{{ card.highlight }}</p>
                <p class="text-xs text-[#4A5E56] leading-relaxed">{{ card.body }}</p>
                <p v-if="card.extra" class="text-xs text-[#6D827A] leading-relaxed pt-1">{{ card.extra }}</p>
              </div>
            </div>

            <div v-if="(wkp.manifestations || []).length > 0" class="pt-2 space-y-3">
              <h4 class="text-sm font-bold text-[#111C10]">Manifestasi Termal Permukaan</h4>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                  v-for="man in wkp.manifestations"
                  :key="man.id"
                  class="bg-white rounded-[24px] p-5 shadow-[0_10px_28px_rgba(20,38,8,0.04)] flex flex-col justify-between gap-3"
                >
                  <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[10px] font-bold uppercase">
                      {{ manifestationLabel(man.type) }}
                    </span>
                    <h5 class="font-display text-sm font-bold text-[#111C10] mt-2.5">{{ man.name }}</h5>
                    <p class="text-xs text-[#5A6B58] mt-1 leading-relaxed">{{ man.description || 'Manifestasi permukaan aktif.' }}</p>
                  </div>
                  <div class="pt-3 border-t border-[#EFF3EA] grid grid-cols-3 gap-2 text-xs">
                    <div><span class="text-[10px] text-[#6D827A] block">Suhu</span><strong class="font-mono">{{ man.temperature_c ? `${formatIdNumber(man.temperature_c)}°C` : '—' }}</strong></div>
                    <div><span class="text-[10px] text-[#6D827A] block">pH</span><strong class="font-mono">{{ (man.ph ?? man.ph_level) ? formatIdNumber(man.ph ?? man.ph_level) : '—' }}</strong></div>
                    <div><span class="text-[10px] text-[#6D827A] block">Debit</span><strong class="font-mono text-[#5C9A11]">{{ man.flow_rate_lps ? `${formatIdNumber(man.flow_rate_lps)} L/dtk` : '—' }}</strong></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-[#EFF3EA]">
              <div>
                <h3 class="font-display text-xl font-bold text-[#111C10]">C. Klasifikasi Sumber Daya &amp; Cadangan Panas Bumi</h3>
                <p class="text-xs text-[#5A6B58] mt-0.5">
                  Standar Acuan: <strong class="text-[#111C10]">{{ wkp.resource_classification_standard || 'SNI 6009:2017 / Basis Data ESDM' }}</strong>
                  <template v-if="wkp.resource_data_year"> &middot; Tahun Data {{ wkp.resource_data_year }}</template>
                </p>
              </div>
              <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-[#F4FCE3] text-[#4D7C0F] self-start sm:self-auto">
                SETIAP KELAS DISAJIKAN TERPISAH
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <div
                v-for="row in resourceMatrixRows"
                :key="row.key"
                class="p-4 rounded-2xl bg-[#F9FBF6] flex flex-col justify-between gap-2.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-bold text-[#111C10]">{{ row.key }}</span>
                  <span class="text-[10px] font-mono font-semibold text-[#4D7C0F] bg-[#F4FCE3] px-2 py-0.5 rounded-full">{{ row.tier }}</span>
                </div>

                <div class="flex items-baseline gap-1.5">
                  <span
                    class="font-display text-xl font-bold tabular-nums"
                    :class="row.value ? 'text-[#111C10]' : 'text-[#6D827A] text-sm font-medium'"
                  >
                    {{ row.value ? formatIdNumber(row.value, 1) : 'Data belum tersedia' }}
                  </span>
                  <span v-if="row.value" class="text-xs font-semibold text-[#5C9A11]">MWe</span>
                </div>

                <div class="w-full h-1.5 rounded-full bg-[#EEF4EB] overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="row.value ? 'bg-[#82B82E]' : 'bg-transparent'"
                    :style="{ width: `${row.pct}%` }"
                  ></div>
                </div>

                <span class="text-[11px] text-[#6D827A]">{{ row.note }}</span>
              </div>
            </div>

            <p v-if="wkp.resource_source_note" class="text-xs text-[#4D7C0F] leading-relaxed bg-[#F4FCE3] rounded-2xl p-4">
              <strong>Catatan Sumber &amp; Verifikasi:</strong> {{ wkp.resource_source_note }}
            </p>
          </div>
        </div>
      </section>

      <!-- ═══════════════════════════════════════════════════════════════════
           BAGIAN 04 — PENGUSAHAAN DAN INFRASTRUKTUR
           ═══════════════════════════════════════════════════════════════════ -->
      <section v-if="hasEngineeringSectionData" id="pengusahaan-infrastruktur" class="py-12 sm:py-16 px-4 sm:px-6 lg:px-8 scroll-mt-24">
        <div class="max-w-7xl mx-auto space-y-10">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
              <span class="font-mono text-xs font-bold text-[#5C9A11] uppercase tracking-wider">Bagian 04 &middot; Hulu ke Hilir Pembangkitan</span>
              <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
                Pengusahaan &amp; <span class="text-[#5C9A11]">Infrastruktur</span>
              </h2>
            </div>

            <button
              v-if="has3dSurfaceModel"
              type="button"
              @click="is3dFullscreen = true"
              class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#142608] hover:bg-[#1F3A0D] text-white text-xs font-semibold transition-all shadow-sm cursor-pointer self-start lg:self-auto"
            >
              <span class="w-2 h-2 rounded-full bg-[#C9F330]"></span>
              <span>Simulasi 3D Fasilitas Permukaan (Fitur Tambahan)</span>
            </button>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-4">
              <h3 class="font-display text-lg font-bold text-[#111C10]">A. Struktur Pengusahaan</h3>
              <dl class="space-y-3 text-xs">
                <div class="flex justify-between gap-3 py-2 border-b border-[#EFF3EA]">
                  <dt class="text-[#6D827A]">Pemegang Izin</dt>
                  <dd class="font-semibold text-[#111C10] text-right">{{ wkp.permit_holder || wkp.developer?.name || 'Data belum tersedia' }}</dd>
                </div>
                <div class="flex justify-between gap-3 py-2 border-b border-[#EFF3EA]">
                  <dt class="text-[#6D827A]">Pengembang (Developer)</dt>
                  <dd class="font-semibold text-[#111C10] text-right">{{ wkp.developer?.name || 'Data belum tersedia' }}</dd>
                </div>
                <div class="flex justify-between gap-3 py-2 border-b border-[#EFF3EA]">
                  <dt class="text-[#6D827A]">Operator</dt>
                  <dd class="font-semibold text-[#111C10] text-right">{{ wkp.operator?.name || 'Data belum tersedia' }}</dd>
                </div>
                <div class="py-2 border-b border-[#EFF3EA]">
                  <dt class="text-[#6D827A]">Mitra &amp; Kontrak</dt>
                  <dd class="font-medium text-[#111C10] mt-0.5 leading-relaxed">{{ wkp.partners_info || 'Data belum tersedia' }}</dd>
                </div>
                <div class="py-1">
                  <dt class="text-[#6D827A]">Dasar Hukum &amp; Skema</dt>
                  <dd class="font-medium text-[#111C10] mt-0.5">{{ wkp.legal_basis || wkp.concession_scheme || 'Data belum tersedia' }}</dd>
                </div>
              </dl>
            </div>

            <div class="lg:col-span-7 bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-4">
              <h3 class="font-display text-lg font-bold text-[#111C10]">B. Pengembangan Lapangan Panas Bumi</h3>
              <div
                v-if="(wkp.fields || []).length > 0"
                class="grid grid-cols-1 gap-4"
                :class="(wkp.fields || []).length > 1 ? 'sm:grid-cols-2' : ''"
              >
                <div
                  v-for="field in wkp.fields"
                  :key="field.id"
                  class="p-4 rounded-2xl bg-[#F9FBF6] flex flex-col justify-between gap-2.5"
                >
                  <div>
                    <div class="flex items-center justify-between gap-2">
                      <span class="font-mono text-[11px] font-bold text-[#5C9A11]">{{ field.code || 'FIELD' }}</span>
                      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#F4FCE3] text-[#4D7C0F]">
                        {{ field.status === 'operational' ? 'Beroperasi' : (field.status || 'Aktif') }}
                      </span>
                    </div>
                    <h4 class="font-display text-base font-bold text-[#111C10] mt-1.5">{{ field.name }}</h4>
                    <p class="text-xs text-[#5A6B58] mt-1 leading-relaxed">{{ field.description || 'Lapangan prospek / produksi dalam wilayah konsesi WKP.' }}</p>
                  </div>
                  <div class="pt-2 border-t border-[#EFF3EA] flex items-center justify-between text-[11px] text-[#6D827A]">
                    <span>Luas: <strong class="text-[#111C10]">{{ field.area_km2 ? `${formatIdNumber(field.area_km2)} km²` : '—' }}</strong></span>
                    <span class="font-mono">{{ formatCoord(field.latitude, true) }}</span>
                  </div>
                </div>
              </div>
              <p v-else class="text-xs text-[#6D827A]">Data rincian pembagian blok/lapangan panas bumi belum dipublikasikan secara terpisah.</p>
            </div>
          </div>

          <div v-if="wellStats.total > 0" class="bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
              <div>
                <h3 class="font-display text-lg font-bold text-[#111C10]">C. Sumur Panas Bumi Terdokumentasi</h3>
                <p class="text-xs text-[#5A6B58] mt-0.5">
                  Sumur terinventarisasi berbasis sumber publik: {{ wellStats.exploration }} Eksplorasi, {{ wellStats.production }} Produksi, {{ wellStats.injection }} Injeksi.
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-1.5">
                <button
                  v-for="wf in [
                    { key: 'all', label: `Semua (${wellStats.total})`, show: true },
                    { key: 'exploration', label: `Eksplorasi (${wellStats.exploration})`, show: wellStats.exploration > 0 },
                    { key: 'production', label: `Produksi (${wellStats.production})`, show: wellStats.production > 0 },
                    { key: 'injection', label: `Injeksi (${wellStats.injection})`, show: wellStats.injection > 0 },
                  ].filter((item) => item.show)"
                  :key="wf.key"
                  type="button"
                  @click="activeWellType = wf.key as any"
                  class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                  :class="activeWellType === wf.key ? 'bg-[#C9F330] text-[#142608]' : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
                >
                  {{ wf.label }}
                </button>
              </div>
            </div>

            <div
              class="grid grid-cols-1 md:grid-cols-2 gap-4"
              :class="filteredWells.length >= 4 ? 'lg:grid-cols-4' : filteredWells.length === 3 ? 'lg:grid-cols-3' : ''"
            >
              <div
                v-for="well in filteredWells"
                :key="well.id"
                class="p-4 rounded-2xl bg-[#F9FBF6] flex flex-col justify-between gap-3"
              >
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[10px] font-bold">
                      {{ wellTypeBadge(well.well_type) }}
                    </span>
                    <span class="font-mono text-[11px] text-[#6D827A]">
                      {{ well.drilled_year || (well.spud_date ? formatYear(well.spud_date) : '—') }}
                    </span>
                  </div>
                  <h4 class="font-display text-sm font-bold text-[#111C10]">{{ well.name }}</h4>
                  <p class="text-xs text-[#5A6B58] leading-relaxed">{{ well.description }}</p>
                </div>

                <div class="pt-2.5 border-t border-[#EFF3EA] space-y-1 text-[11px]">
                  <div class="flex items-center justify-between">
                    <span class="text-[#6D827A]">Kedalaman</span>
                    <strong class="font-mono text-[#111C10]">{{ well.depth_m ? `${formatIdNumber(well.depth_m, 0)} m` : 'Data belum tersedia' }}</strong>
                  </div>
                  <div class="flex items-center justify-between">
                    <span class="text-[#6D827A]">Status</span>
                    <strong class="text-[#5C9A11]">{{ well.status === 'active' ? 'Aktif' : well.status === 'completed' ? 'Selesai / Historis' : (well.status || '—') }}</strong>
                  </div>
                  <p v-if="well.source_note" class="text-[10px] text-[#5C9A11] pt-1 truncate" :title="well.source_note">
                    Sumber: {{ well.source_note }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div v-if="allUnits.length > 0" class="bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
              <div>
                <h3 class="font-display text-lg font-bold text-[#111C10]">D. Fasilitas Pembangkit Listrik Panas Bumi (Per Unit)</h3>
                <p class="text-xs text-[#5A6B58] mt-0.5">
                  Total beroperasi komersial: <strong class="text-[#5C9A11]">{{ formatIdNumber(commercialOperationalMw, 1) }} MW</strong>
                  <template v-if="ownUseBinaryMw > 0"> (+ {{ formatIdNumber(ownUseBinaryMw, 1) }} MW Binary Internal)</template>
                </p>
              </div>

              <div class="flex flex-wrap items-center gap-2">
                <div v-if="unitBlockOptions.length > 0" class="flex flex-wrap items-center gap-1.5">
                  <button
                    type="button"
                    @click="activeUnitBlock = 'all'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                    :class="activeUnitBlock === 'all' ? 'bg-[#C9F330] text-[#142608]' : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
                  >
                    Semua ({{ allUnits.length }})
                  </button>
                  <button
                    v-for="blk in unitBlockOptions"
                    :key="blk"
                    type="button"
                    @click="activeUnitBlock = blk"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                    :class="activeUnitBlock === blk ? 'bg-[#C9F330] text-[#142608]' : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
                  >
                    {{ blk }}
                  </button>
                </div>

                <div class="inline-flex rounded-full bg-[#F9FBF6] p-1 text-[11px] font-semibold">
                  <button
                    type="button"
                    @click="unitDisplayMode = 'cards'"
                    class="px-3 py-1 rounded-full cursor-pointer transition-colors"
                    :class="unitDisplayMode === 'cards' ? 'bg-white text-[#142608] shadow-2xs' : 'text-[#6D827A]'"
                  >
                    Kartu
                  </button>
                  <button
                    type="button"
                    @click="unitDisplayMode = 'table'"
                    class="px-3 py-1 rounded-full cursor-pointer transition-colors"
                    :class="unitDisplayMode === 'table' ? 'bg-white text-[#142608] shadow-2xs' : 'text-[#6D827A]'"
                  >
                    Tabel
                  </button>
                </div>
              </div>
            </div>

            <!-- Quick Power Plant Group Selector for multi-plant WKPs (e.g., Kamojang + Darajat) -->
            <div v-if="(wkp.power_plants || []).length > 1" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
              <button
                v-for="plant in wkp.power_plants"
                :key="plant.id"
                type="button"
                @click="selectPlantForUnitFilter(plant)"
                class="p-4 rounded-2xl text-left transition-all cursor-pointer flex items-center justify-between gap-3"
                :class="activeUnitBlock !== 'all' && plant?.units?.[0]?.location_name === activeUnitBlock
                  ? 'bg-[#142608] text-white shadow-sm'
                  : 'bg-[#F9FBF6] hover:bg-[#F4FCE3] text-[#111C10]'"
              >
                <div class="min-w-0">
                  <span
                    class="text-[10px] font-mono font-bold uppercase tracking-wider"
                    :class="activeUnitBlock !== 'all' && plant?.units?.[0]?.location_name === activeUnitBlock ? 'text-[#C9F330]' : 'text-[#5C9A11]'"
                  >
                    {{ plant.code || 'PLTP' }} &middot; {{ plantTechLabel(plant.type) }}
                  </span>
                  <h4 class="font-display text-base font-bold truncate mt-0.5">{{ plant.name }}</h4>
                </div>
                <div class="text-right shrink-0">
                  <span class="font-display text-lg font-bold tabular-nums">{{ formatIdNumber(plant.installed_capacity_mw, 0) }} MW</span>
                  <span
                    class="block text-[10px]"
                    :class="activeUnitBlock !== 'all' && plant?.units?.[0]?.location_name === activeUnitBlock ? 'text-white/75' : 'text-[#6D827A]'"
                  >
                    {{ (plant.units || []).length }} unit
                  </span>
                </div>
              </button>
            </div>

            <div v-if="unitDisplayMode === 'cards'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <div
                v-for="unit in filteredUnits"
                :key="unit.id"
                class="p-5 rounded-2xl bg-[#F9FBF6] hover:bg-[#F4FCE3]/55 transition-colors flex flex-col justify-between gap-3.5"
              >
                <div class="space-y-2">
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#C9F330] text-[#142608]">
                      {{ formatIdNumber(unit.capacity_mw, 1) }} MW
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white text-[#4D7C0F]">
                      COD {{ formatYear(unit.commercial_operation_date) }}
                    </span>
                  </div>
                  <h4 class="font-display text-base font-bold text-[#111C10]">{{ unit.name }}</h4>
                  <p class="text-[11px] font-medium text-[#5C9A11]">{{ plantTechLabel(unit.type || unit.plantType) }}</p>
                </div>

                <dl class="pt-3 border-t border-[#EFF3EA] space-y-1 text-[11px]">
                  <div class="flex justify-between gap-2">
                    <dt class="text-[#6D827A]">Lokasi:</dt>
                    <dd class="font-medium text-[#111C10] text-right">{{ unit.location_name || wkp.province }}</dd>
                  </div>
                  <div class="flex justify-between gap-2">
                    <dt class="text-[#6D827A]">Pemilik:</dt>
                    <dd class="font-medium text-[#111C10] text-right">{{ unit.owner_name || wkp.operator?.name || 'Pengelola PLTP' }}</dd>
                  </div>
                </dl>
              </div>
            </div>

            <div v-else class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-[#EFF3EA] text-[#6D827A] uppercase text-[11px]">
                    <th class="py-2.5 pr-4 font-semibold">Nama Unit</th>
                    <th class="py-2.5 pr-4 font-semibold">Kapasitas</th>
                    <th class="py-2.5 pr-4 font-semibold">Lokasi</th>
                    <th class="py-2.5 pr-4 font-semibold">Teknologi</th>
                    <th class="py-2.5 pr-4 font-semibold">Pemilik / Skema</th>
                    <th class="py-2.5 pr-4 font-semibold">COD</th>
                    <th class="py-2.5 font-semibold">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[#EFF3EA]">
                  <tr v-for="unit in filteredUnits" :key="unit.id">
                    <td class="py-3 pr-4 font-bold text-[#111C10] whitespace-nowrap">{{ unit.name }}</td>
                    <td class="py-3 pr-4 font-mono font-bold text-[#5C9A11] whitespace-nowrap">{{ formatIdNumber(unit.capacity_mw, 1) }} MW</td>
                    <td class="py-3 pr-4 text-[#111C10] whitespace-nowrap">{{ unit.location_name || wkp.regency || wkp.province }}</td>
                    <td class="py-3 pr-4 text-[#111C10] whitespace-nowrap">{{ plantTechLabel(unit.type || unit.plantType) }}</td>
                    <td class="py-3 pr-4 text-[#5A6B58] min-w-[200px]">{{ unit.owner_name || wkp.operator?.name || 'Pengelola PLTP' }}</td>
                    <td class="py-3 pr-4 font-mono text-[#111C10] whitespace-nowrap">{{ formatYear(unit.commercial_operation_date) }}</td>
                    <td class="py-3 whitespace-nowrap">
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4FCE3] text-[#4D7C0F]">
                        {{ unit.status === 'operational' ? 'Beroperasi' : (unit.status || '—') }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div v-if="(production.yearly_totals || []).length > 0" class="bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <h3 class="font-display text-lg font-bold text-[#111C10]">E. Kinerja Produksi Uap &amp; Listrik Aktual</h3>
                <p class="text-xs text-[#5A6B58] mt-0.5">{{ production.grid_connection || 'Sistem Interkoneksi Regional' }} &middot; Klik tahun untuk melihat proporsi unit</p>
              </div>
              <span
                class="px-2.5 py-1 rounded-full text-[10px] font-bold border self-start"
                :class="resolveVerificationMeta(production.verification_status || 'company_publication').badgeClass"
              >
                {{ resolveVerificationMeta(production.verification_status || 'company_publication').label }}
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <button
                v-for="yr in production.yearly_totals"
                :key="yr.year"
                type="button"
                @click="selectedProdYear = Number(yr.year)"
                class="p-4 rounded-2xl text-left transition-all cursor-pointer space-y-2"
                :class="selectedProdYear === Number(yr.year)
                  ? 'bg-[#142608] text-white shadow-md'
                  : 'bg-[#F9FBF6] text-[#111C10] hover:bg-[#F4FCE3]'"
              >
                <div class="flex items-center justify-between">
                  <span class="font-mono text-xs font-bold" :class="selectedProdYear === Number(yr.year) ? 'text-[#C9F330]' : 'text-[#5C9A11]'">
                    Tahun {{ yr.year }}
                  </span>
                  <span v-if="selectedProdYear === Number(yr.year)" class="text-[10px] font-bold bg-[#C9F330] text-[#142608] px-2 py-0.5 rounded-full">
                    Aktif
                  </span>
                </div>
                <div class="font-display text-2xl font-bold tabular-nums">
                  {{ formatIdNumber(yr.total_gwh, 2) }} <span class="text-xs font-semibold opacity-80">GWh</span>
                </div>
                <div class="w-full h-1.5 rounded-full overflow-hidden" :class="selectedProdYear === Number(yr.year) ? 'bg-white/15' : 'bg-[#EEF4EB]'">
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="selectedProdYear === Number(yr.year) ? 'bg-[#C9F330]' : 'bg-[#82B82E]'"
                    :style="{ width: `${Math.round(((Number(yr.total_gwh) || 0) / maxYearlyGwh) * 100)}%` }"
                  ></div>
                </div>
                <span class="text-[11px] block" :class="selectedProdYear === Number(yr.year) ? 'text-white/75' : 'text-[#6D827A]'">{{ yr.unit }}</span>
              </button>
            </div>

            <div v-if="(production.unit_breakdown || []).length > 0" class="space-y-3 pt-2">
              <div class="flex items-center justify-between text-xs font-semibold text-[#111C10]">
                <span>Kontribusi Produksi Per Unit ({{ selectedProdYear }})</span>
                <span class="font-mono text-[#5C9A11]">Satuan: GWh</span>
              </div>
              <div class="space-y-2.5">
                <div
                  v-for="row in production.unit_breakdown"
                  :key="row.unit"
                  class="grid grid-cols-12 items-center gap-3 text-xs"
                >
                  <div class="col-span-5 sm:col-span-4">
                    <span class="font-semibold text-[#111C10] block truncate">{{ row.unit }}</span>
                    <span class="text-[10px] text-[#6D827A]">{{ row.commodity }}</span>
                  </div>
                  <div class="col-span-5 sm:col-span-6">
                    <div class="w-full h-2.5 rounded-full bg-[#F9FBF6] overflow-hidden">
                      <div
                        class="h-full rounded-full bg-[#82B82E] transition-all duration-500"
                        :style="{ width: `${Math.max(6, Math.round(((Number(productionUnitValue(row)) || 0) / maxUnitProdInYear) * 100))}%` }"
                      ></div>
                    </div>
                  </div>
                  <div class="col-span-2 text-right font-mono font-bold text-[#5C9A11]">
                    {{ formatIdNumber(productionUnitValue(row), 2) }}
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs pt-4 border-t border-[#EFF3EA]">
              <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                <span class="font-semibold text-[#5C9A11] block">Produksi Uap / Fluida</span>
                <p class="text-[#5A6B58] mt-1 leading-relaxed">{{ production.steam_production_note || 'Data belum tersedia' }}</p>
              </div>
              <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                <span class="font-semibold text-[#5C9A11] block">Faktor Kapasitas</span>
                <p class="text-[#5A6B58] mt-1 leading-relaxed">{{ production.capacity_factor_note || 'Data belum tersedia' }}</p>
              </div>
              <div class="p-3.5 rounded-2xl bg-[#F9FBF6]">
                <span class="font-semibold text-[#5C9A11] block">Pemanfaatan Langsung</span>
                <p class="text-[#5A6B58] mt-1 leading-relaxed">{{ production.direct_use_note || 'Data belum tersedia' }}</p>
              </div>
            </div>

            <p v-if="production.source" class="text-[11px] text-[#6D827A]">
              Sumber Produksi: {{ production.source }}
            </p>
          </div>

          <div v-if="(wkp.projects || []).length > 0" class="bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <h3 class="font-display text-lg font-bold text-[#111C10]">F. Rencana Pengembangan &amp; Proyek Ekspansi</h3>
                <p class="text-xs text-[#5A6B58] mt-0.5">Dipisahkan secara ketat dari kapasitas pembangkit yang telah beroperasi.</p>
              </div>
              <span class="font-mono text-xs font-bold px-3.5 py-1.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] self-start sm:self-auto">
                Total Direncanakan: {{ formatIdNumber(expansionPlannedMw, 1) }} MW
              </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div
                v-for="proj in wkp.projects"
                :key="proj.id"
                class="p-5 rounded-2xl bg-[#F9FBF6] border border-dashed border-[#82B82E]/50 flex flex-col justify-between gap-4"
              >
                <div class="space-y-2.5">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#142608] text-[#C9F330]">
                      {{ projectStageLabel(proj.project_stage || proj.status) }}
                    </span>
                    <span
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                      :class="resolveVerificationMeta(proj.verification_status).badgeClass"
                    >
                      {{ resolveVerificationMeta(proj.verification_status).label }}
                    </span>
                  </div>
                  <h4 class="font-display text-base font-bold text-[#111C10]">{{ proj.name }}</h4>
                  <p class="text-xs text-[#5A6B58] leading-relaxed">{{ proj.description }}</p>
                </div>

                <div class="pt-3 border-t border-[#EFF3EA] grid grid-cols-3 gap-2 text-xs">
                  <div>
                    <span class="text-[10px] text-[#6D827A] block">Kapasitas Rencana</span>
                    <strong class="font-mono text-[#5C9A11]">{{ proj.capacity_mw ? `${formatIdNumber(proj.capacity_mw, 1)} MW` : '—' }}</strong>
                  </div>
                  <div>
                    <span class="text-[10px] text-[#6D827A] block">Target COD</span>
                    <strong class="font-mono text-[#111C10]">{{ proj.target_cod_year || 'Belum ditetapkan' }}</strong>
                  </div>
                  <div>
                    <span class="text-[10px] text-[#6D827A] block">Pembaruan Info</span>
                    <strong class="font-mono text-[#111C10]">{{ proj.info_year || '2025' }}</strong>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ═══════════════════════════════════════════════════════════════════
           BAGIAN 05 — MASYARAKAT DAN LINGKUNGAN
           ═══════════════════════════════════════════════════════════════════ -->
      <section v-if="hasSocietyEnvironmentData" id="masyarakat-lingkungan" class="py-12 sm:py-16 px-4 sm:px-6 lg:px-8 scroll-mt-24">
        <div class="max-w-7xl mx-auto space-y-10">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
              <span class="font-mono text-xs font-bold text-[#5C9A11] uppercase tracking-wider">Bagian 05 &middot; Sosial, Ekonomi &amp; Pemantauan Ekologi</span>
              <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
                Masyarakat &amp; <span class="text-[#5C9A11]">Lingkungan</span>
              </h2>
            </div>
            <p class="text-xs sm:text-sm text-[#5A6B58] max-w-md leading-relaxed">
              Kondisi sosio-demografis BPS, program kemitraan warga (CSR/TJSL), dokumen pemantauan lingkungan, dan keterbukaan publik.
            </p>
          </div>

          <div v-if="wkp.community_profile" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-4">
              <div class="flex items-center justify-between gap-2">
                <h3 class="font-display text-lg font-bold text-[#111C10]">A. Kondisi Wilayah &amp; Masyarakat</h3>
                <span
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                  :class="resolveVerificationMeta(wkp.community_profile.verification_status).badgeClass"
                >
                  {{ resolveVerificationMeta(wkp.community_profile.verification_status).label }}
                </span>
              </div>

              <div class="space-y-3 text-xs leading-relaxed text-[#4A5E56]">
                <p><strong class="text-[#111C10]">Konteks Administrasi:</strong> {{ wkp.community_profile.administrative_context || 'Data belum tersedia' }}</p>
                <p><strong class="text-[#111C10]">Mata Pencaharian &amp; Pertanian:</strong> {{ wkp.community_profile.local_economic_activities || 'Data belum tersedia' }}</p>
                <p v-if="wkp.community_profile.land_use_context"><strong class="text-[#111C10]">Penggunaan Lahan:</strong> {{ wkp.community_profile.land_use_context }}</p>
              </div>

              <div v-if="villageList.length > 0" class="pt-3 border-t border-[#EFF3EA] space-y-2">
                <span class="text-xs font-semibold text-[#111C10] block">Desa / Kelurahan Sekitar Wilayah Kerja</span>
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="v in (showAllVillages ? villageList : villageList.slice(0, 8))"
                    :key="v"
                    class="px-2.5 py-1 rounded-full bg-[#F9FBF6] text-[11px] text-[#5A6B58]"
                  >
                    {{ v }}
                  </span>
                  <button
                    v-if="villageList.length > 8"
                    type="button"
                    @click="showAllVillages = !showAllVillages"
                    class="px-2.5 py-1 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-[11px] font-semibold cursor-pointer"
                  >
                    {{ showAllVillages ? 'Ringkas' : `+${villageList.length - 8} lainnya` }}
                  </button>
                </div>
              </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-[28px] p-6 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-4">
              <h4 class="font-display text-base font-bold text-[#111C10]">Data Kependudukan (BPS) &amp; Bonus Produksi</h4>

              <div v-if="(wkp.community_profile.population_stats || []).length > 0" class="space-y-2.5">
                <div
                  v-for="pop in wkp.community_profile.population_stats"
                  :key="pop.region"
                  class="p-3.5 rounded-2xl bg-[#F9FBF6] flex items-center justify-between gap-2 text-xs"
                >
                  <div>
                    <strong class="text-[#111C10] block">{{ pop.region }}</strong>
                    <span class="text-[11px] text-[#6D827A]">{{ pop.source }} ({{ pop.year }})</span>
                  </div>
                  <span class="font-mono font-bold text-[#5C9A11] shrink-0">{{ pop.population }}</span>
                </div>
              </div>
              <p v-else class="text-xs text-[#6D827A]">
                {{ wkp.community_profile.population_context || 'Data kependudukan BPS terperinci belum tersedia.' }}
              </p>

              <div v-if="wkp.community_profile.production_bonus_notes" class="p-4 rounded-2xl bg-[#F4FCE3] text-xs text-[#4D7C0F]">
                <strong class="text-[#3F6B0B] block mb-1">Bonus Produksi Daerah</strong>
                <p class="leading-relaxed">{{ wkp.community_profile.production_bonus_notes }}</p>
              </div>
            </div>
          </div>

          <div v-if="(wkp.csr_programs || []).length > 0" class="space-y-4">
            <h3 class="font-display text-lg font-bold text-[#111C10]">B. Program Pemberdayaan Masyarakat (TJSL / CSR &amp; Pemanfaatan Langsung)</h3>
            <div
              class="grid grid-cols-1 gap-5"
              :class="(wkp.csr_programs || []).length === 2 ? 'md:grid-cols-2' : (wkp.csr_programs || []).length >= 3 ? 'md:grid-cols-3' : ''"
            >
              <article
                v-for="csr in wkp.csr_programs"
                :key="csr.id"
                class="bg-white rounded-[26px] p-5 sm:p-6 shadow-[0_12px_32px_rgba(20,38,8,0.045)] hover:shadow-[0_18px_40px_rgba(20,38,8,0.08)] transition-all flex flex-col justify-between gap-4"
              >
                <div class="space-y-2.5">
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-[#5C9A11]">{{ csr.implementation_year || '—' }}</span>
                    <span
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                      :class="resolveVerificationMeta(csr.verification_status).badgeClass"
                    >
                      {{ resolveVerificationMeta(csr.verification_status).label }}
                    </span>
                  </div>
                  <h4 class="font-display text-base font-bold text-[#111C10] leading-snug">{{ csr.program_name }}</h4>
                  <p class="text-xs text-[#5A6B58] leading-relaxed">{{ csr.description }}</p>
                </div>

                <dl class="pt-3 border-t border-[#EFF3EA] space-y-1.5 text-[11px]">
                  <div><dt class="text-[#6D827A] inline">Lokasi:</dt> <dd class="inline font-medium text-[#111C10]">{{ csr.location_village || csr.location_regency || wkp.province }}</dd></div>
                  <div v-if="csr.target_beneficiaries"><dt class="text-[#6D827A] inline">Sasaran:</dt> <dd class="inline font-medium text-[#111C10]">{{ csr.target_beneficiaries }}</dd></div>
                  <div v-if="csr.documented_outputs"><dt class="text-[#6D827A] inline">Hasil:</dt> <dd class="inline text-[#111C10]">{{ csr.documented_outputs }}</dd></div>
                  <div><dt class="text-[#6D827A] inline">Anggaran:</dt> <dd class="inline font-mono text-[#111C10]">{{ formatIdr(csr.reported_budget_idr) }}</dd></div>
                </dl>
              </article>
            </div>
          </div>

          <div v-if="envRecord" class="bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_14px_38px_rgba(20,38,8,0.045)] space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-[#EFF3EA]">
              <div>
                <h3 class="font-display text-lg font-bold text-[#111C10]">C &amp; D. Pengelolaan Lingkungan &amp; Keterbukaan Publik</h3>
                <p class="text-xs text-[#5A6B58] mt-0.5">{{ envRecord.amdal_document || 'Pemantauan lingkungan operasional' }}</p>
              </div>
              <span v-if="envRecord.proper_rating" class="px-3.5 py-1 rounded-full bg-[#F4FCE3] text-[#4D7C0F] text-xs font-bold self-start lg:self-auto">
                {{ envRecord.proper_rating }}
              </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button
                v-for="tab in envTabs"
                :key="tab.key"
                type="button"
                @click="activeEnvAspect = tab.key"
                class="px-3.5 py-2 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                :class="activeEnvAspect === tab.key
                  ? 'bg-[#C9F330] text-[#142608]'
                  : 'bg-[#F9FBF6] text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
              >
                {{ tab.label }}
              </button>
            </div>

            <div v-if="currentEnvTab" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <div class="lg:col-span-8 p-5 rounded-2xl bg-[#F9FBF6] space-y-2.5">
                <h4 class="font-display text-base font-bold text-[#111C10]">{{ currentEnvTab.title }}</h4>
                <p class="text-xs sm:text-sm text-[#4A5E56] leading-relaxed">{{ currentEnvTab.text }}</p>
                <p v-if="currentEnvTab.sub" class="text-xs text-[#6D827A] leading-relaxed pt-2 border-t border-[#EFF3EA]">
                  {{ currentEnvTab.sub }}
                </p>
              </div>

              <div class="lg:col-span-4 p-5 rounded-2xl bg-[#F4FCE3] space-y-2.5 text-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#4D7C0F] block">
                  Temuan Pemantauan ({{ envRecord.monitoring_year || 'Terkini' }})
                </span>
                <p class="text-[#3F6B0B] leading-relaxed">
                  {{ envRecord.monitoring_findings || 'Data temuan berkala tersedia pada laporan keberlanjutan terkait.' }}
                </p>
                <p class="text-[11px] text-[#4D7C0F] pt-2 border-t border-[#82B82E]/25">
                  Sumber: {{ envRecord.source || 'Instansi Terkait' }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ═══════════════════════════════════════════════════════════════════
           BAGIAN 06 — KETERBUKAAN INFORMASI DAN REFERENSI
           ═══════════════════════════════════════════════════════════════════ -->
      <section id="keterbukaan-informasi" class="py-12 sm:py-20 px-4 sm:px-6 lg:px-8 scroll-mt-24">
        <div class="max-w-7xl mx-auto space-y-6">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
              <span class="font-mono text-xs font-bold text-[#5C9A11] uppercase tracking-wider">Bagian 06 &middot; Repositori Dokumen &amp; Audit Sumber</span>
              <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-semibold text-[#111C10] tracking-[-0.03em] leading-[1.12]">
                Keterbukaan <span class="text-[#5C9A11]">Informasi &amp; Referensi</span>
              </h2>
            </div>
            <p class="text-xs sm:text-sm text-[#5A6B58] max-w-md leading-relaxed">
              Telusuri dokumen penetapan, laporan resmi perusahaan, kajian lingkungan, dan prosiding ilmiah terverifikasi untuk {{ heroDisplayTitle }}.
            </p>
          </div>

          <WkpDocumentsRepository
            :wkp-name="heroDisplayTitle"
            :documents="wkp.documents || []"
            :research="wkp.research || []"
            :datasets="wkp.datasets || []"
          />
        </div>
      </section>

      <!-- CLOSING BAND MATCHED TO GEONUSA #EBF4E1 QUOTE / ECOSYSTEM BAND -->
      <section class="py-14 sm:py-20 bg-[#EBF4E1] px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto text-center space-y-6">
          <figure>
            <blockquote class="font-display italic font-bold text-[#142608] text-2xl sm:text-3xl lg:text-[40px] tracking-[-0.025em] leading-[1.2]">
              &ldquo;Dekatkan potensi panas bumi Nusantara pada pemiliknya&rdquo;
            </blockquote>
            <figcaption class="mt-4 text-[11px] sm:text-xs font-semibold uppercase tracking-[0.22em] text-[#4E614B]">
              &mdash; GEONUSA INSTITUTE
            </figcaption>
          </figure>

          <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <Link
              :href="`/atlas?search=${encodeURIComponent(wkp.name)}`"
              class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-xs sm:text-sm font-bold transition-colors"
            >
              <span>Buka Geothermal Atlas</span>
              <span>&rarr;</span>
            </Link>
            <Link
              :href="`/wkp?near=${encodeURIComponent(wkp.slug)}`"
              class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-[#F4FCE3] text-[#111C10] text-xs sm:text-sm font-semibold shadow-xs transition-colors"
            >
              <span>Cari WKP Terdekat di Direktori</span>
            </Link>
            <Link
              :href="`/edukasi?wkp=${encodeURIComponent(wkp.slug)}`"
              class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-[#F4FCE3] text-[#111C10] text-xs sm:text-sm font-semibold shadow-xs transition-colors"
            >
              <span>Edukasi &amp; Regulasi Panas Bumi</span>
            </Link>
          </div>
        </div>
      </section>
    </div>

    <!-- Optional Supplementary 3D Modal -->
    <div
      v-if="has3dSurfaceModel && is3dFullscreen"
      role="dialog"
      aria-modal="true"
      :aria-label="`Simulasi 3D PLTP ${heroDisplayTitle}`"
      class="fixed inset-0 z-[70] bg-[#0b1117] flex flex-col"
    >
      <div class="flex items-center justify-between px-4 sm:px-6 py-3 bg-[#0f1722] border-b border-slate-800 text-white">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-2 h-2 rounded-full bg-[#C9F330] shrink-0"></span>
          <span class="font-display text-sm font-semibold truncate">
            Simulasi 3D Fasilitas Permukaan (Fitur Tambahan) &mdash; {{ heroDisplayTitle }}
          </span>
        </div>
        <div class="flex items-center gap-2">
          <a
            :href="pltp3dSrc"
            target="_blank"
            rel="noopener noreferrer"
            class="px-3.5 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold"
          >
            Tab Baru &nearr;
          </a>
          <button
            type="button"
            @click="is3dFullscreen = false"
            class="px-3.5 py-1.5 rounded-full bg-[#C9F330] text-[#142608] text-xs font-bold cursor-pointer"
          >
            Tutup &times;
          </button>
        </div>
      </div>
      <iframe
        :src="pltp3dSrc"
        :title="`Simulasi 3D PLTP — ${heroDisplayTitle}`"
        class="w-full flex-1 border-0"
        allowfullscreen
      ></iframe>
    </div>

    <!-- Floating Quick Section Switcher Pill (Anti-Navbar Collision, Appears Below Hero) -->
    <Transition
      enter-active-class="transition duration-250 ease-out"
      enter-from-class="opacity-0 translate-y-3"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-3"
    >
      <div
        v-if="showFloatingQuickDock"
        class="fixed bottom-4 left-1/2 -translate-x-1/2 z-40 max-w-[94vw] pointer-events-auto"
      >
        <div class="inline-flex items-center gap-1 bg-white/95 backdrop-blur-xl rounded-full p-1.5 shadow-[0_14px_38px_rgba(20,38,8,0.14)] ring-1 ring-[#142608]/8 overflow-x-auto no-scrollbar max-w-full">
          <button
            v-for="item in sectionsNav"
            :key="`float-${item.id}`"
            type="button"
            @click="scrollToSection(item.id)"
            :title="item.label"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0"
            :class="activeSectionId === item.id
              ? 'bg-[#142608] text-[#C9F330]'
              : 'text-[#5A6B58] hover:bg-[#F4FCE3] hover:text-[#111C10]'"
          >
            <span class="font-mono font-bold">{{ item.num }}</span>
            <span class="hidden sm:inline" v-if="activeSectionId === item.id">{{ item.label }}</span>
          </button>
          <span class="w-px h-4 bg-[#E4EAE5] mx-0.5 shrink-0"></span>
          <button
            type="button"
            @click="scrollToTop"
            aria-label="Kembali ke atas"
            class="px-3 py-1.5 rounded-full bg-[#C9F330] hover:bg-[#BAE622] text-[#142608] text-[11px] font-bold whitespace-nowrap transition-colors cursor-pointer shrink-0"
          >
            &uarr; Atas
          </button>
        </div>
      </div>
    </Transition>
  </PublicLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
