<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import GNCard from '@/Components/UI/GNCard.vue'
import GNStatCard from '@/Components/UI/GNStatCard.vue'
import GNBadge from '@/Components/UI/GNBadge.vue'
import GNButton from '@/Components/UI/GNButton.vue'
import GNEmptyState from '@/Components/UI/GNEmptyState.vue'

interface LinkedEntity {
  slug: string
  name: string
}

interface MediaItem {
  entity_type: 'wkp' | 'power_plant'
  entity_id: number
  slug: string
  name: string
  subtitle: string
  status: string
  status_label: string
  is_operational: boolean
  published: boolean
  image_url: string | null
  raw_image_url: string | null
  caption: string
  source: string
  plant_name: string | null
  capacity_mw: number | null
  is_custom: boolean
  is_inherited: boolean
  linked_entities: LinkedEntity[]
  public_url: string
}

interface PresetItem {
  slug: string
  url: string
  raw_url: string
  label: string
  category: 'PLTP' | 'WKP'
}

const props = defineProps<{
  items: MediaItem[]
  presets: PresetItem[]
  initialSearch?: string
  stats: {
    total_wkp: number
    wkp_with_photo: number
    total_plants: number
    plants_with_photo: number
    custom_overrides: number
  }
}>()

const search = ref(props.initialSearch || '')
const activeFilter = ref<'all' | 'wkp' | 'power_plant' | 'operation' | 'missing' | 'custom'>('all')

const filteredItems = computed(() => {
  const q = search.value.trim().toLowerCase()
  return props.items.filter((item) => {
    if (activeFilter.value === 'wkp' && item.entity_type !== 'wkp') return false
    if (activeFilter.value === 'power_plant' && item.entity_type !== 'power_plant') return false
    if (activeFilter.value === 'operation' && !item.is_operational) return false
    if (activeFilter.value === 'missing' && item.image_url) return false
    if (activeFilter.value === 'custom' && !item.is_custom && !item.is_inherited) return false

    if (!q) return true
    return (
      item.name.toLowerCase().includes(q) ||
      item.slug.toLowerCase().includes(q) ||
      item.subtitle.toLowerCase().includes(q) ||
      (item.plant_name || '').toLowerCase().includes(q)
    )
  })
})

const selectedItem = ref<MediaItem | null>(null)
const inputMode = ref<'upload' | 'preset'>('upload')
const uploadFile = ref<File | null>(null)
const localObjectUrl = ref<string | null>(null)
const presetUrl = ref('')
const captionInput = ref('')
const sourceInput = ref('')
const syncLinked = ref(true)
const saving = ref(false)
const formError = ref<string | null>(null)

const revokeObjectUrl = () => {
  if (localObjectUrl.value) {
    URL.revokeObjectURL(localObjectUrl.value)
    localObjectUrl.value = null
  }
}

const openEditor = (item: MediaItem) => {
  revokeObjectUrl()
  selectedItem.value = item
  inputMode.value = 'upload'
  uploadFile.value = null
  presetUrl.value = item.raw_image_url || ''
  captionInput.value = item.caption || ''
  sourceInput.value = item.source || ''
  syncLinked.value = item.linked_entities.length > 0
  formError.value = null
}

const closeEditor = () => {
  revokeObjectUrl()
  selectedItem.value = null
  uploadFile.value = null
  formError.value = null
}

const onFileSelected = (e: Event) => {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0] || null
  revokeObjectUrl()
  uploadFile.value = file
  formError.value = null
  if (file) {
    localObjectUrl.value = URL.createObjectURL(file)
  }
}

const previewSrc = computed(() => {
  if (inputMode.value === 'upload' && localObjectUrl.value) {
    return localObjectUrl.value
  }
  if (inputMode.value === 'preset' && presetUrl.value) {
    return presetUrl.value
  }
  return selectedItem.value?.image_url || null
})

const choosePreset = (preset: PresetItem) => {
  inputMode.value = 'preset'
  uploadFile.value = null
  revokeObjectUrl()
  presetUrl.value = preset.raw_url
}

const submitMedia = () => {
  if (!selectedItem.value || saving.value) return
  formError.value = null

  if (inputMode.value === 'upload' && !uploadFile.value && !selectedItem.value.raw_image_url) {
    formError.value = 'Pilih file foto terlebih dahulu untuk diunggah.'
    return
  }

  if (inputMode.value === 'preset' && !presetUrl.value.trim()) {
    formError.value = 'Pilih salah satu gambar galeri atau masukkan URL HTTPS/lokal.'
    return
  }

  const payload = new FormData()
  payload.append('slug', selectedItem.value.slug)
  payload.append('entity_type', selectedItem.value.entity_type)
  payload.append('entity_id', String(selectedItem.value.entity_id))
  payload.append('caption', captionInput.value)
  payload.append('source', sourceInput.value)
  payload.append('sync_linked', syncLinked.value ? '1' : '0')

  if (inputMode.value === 'upload' && uploadFile.value) {
    payload.append('image', uploadFile.value)
  } else if (presetUrl.value.trim()) {
    payload.append('preset_url', presetUrl.value.trim())
  }

  saving.value = true
  router.post('/admin/media', payload, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      closeEditor()
    },
    onError: (errors) => {
      formError.value = Object.values(errors).flat().join(' ') || 'Gagal menyimpan media.'
    },
    onFinish: () => {
      saving.value = false
    },
  })
}

const resetToDefault = (item: MediaItem) => {
  if (!item.is_custom) return
  router.delete(`/admin/media/${encodeURIComponent(item.slug)}`, {
    preserveScroll: true,
  })
}

onUnmounted(() => {
  revokeObjectUrl()
})
</script>

<template>
  <Head title="Pusat Media WKP & PLTP — GEONUSA Admin" />

  <AdminLayout>
    <template #title>
      Pusat Media Terpusat (WKP &amp; PLTP)
    </template>

    <div class="space-y-6">
      <!-- Single Source of Truth Banner -->
      <div class="p-4 rounded-xl bg-gn-soft border border-gn-emerald/30 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3">
          <div class="w-10 h-10 rounded-lg bg-gn-deep-forest text-gn-emerald flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </div>
          <div>
            <h2 class="text-sm font-bold text-gn-deep-forest">Satu Sumber Kebenaran Gambar (Single Source of Truth)</h2>
            <p class="text-xs text-gn-text-secondary">
              Setiap pembaruan foto WKP atau PLTP di sini langsung tersinkronisasi ke <strong>Beranda</strong>, <strong>WKP Explorer</strong>, <strong>Detail WKP</strong>, dan <strong>Geothermal Atlas</strong> secara otomatis dengan cache-busting instan.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <Link
            href="/wkp"
            target="_blank"
            class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gn-border text-gn-text hover:bg-gn-bg transition-colors"
          >
            Buka WKP Explorer
          </Link>
          <Link
            href="/atlas"
            target="_blank"
            class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gn-deep-forest text-white hover:bg-gn-forest transition-colors"
          >
            Buka Geothermal Atlas
          </Link>
        </div>
      </div>

      <!-- Summary KPIs -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <GNStatCard
          label="Cakupan Foto WKP"
          :value="`${stats.wkp_with_photo}/${stats.total_wkp}`"
          subtext="WKP memiliki dokumentasi visual"
          provenance="WKP Explorer"
        />
        <GNStatCard
          label="Cakupan Foto PLTP"
          :value="`${stats.plants_with_photo}/${stats.total_plants}`"
          subtext="Unit pembangkit memiliki visual"
          provenance="Atlas & Beranda"
        />
        <GNStatCard
          label="Kustomisasi Dasbor"
          :value="stats.custom_overrides"
          subtext="Entri dikelola via Pusat Media"
          provenance="Database Active"
        />
        <GNStatCard
          label="Koleksi Preset"
          :value="presets.length"
          subtext="Foto terverifikasi siap pakai"
          provenance="Media Library"
        />
      </div>

      <!-- Search + Filter Pills -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-md">
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama WKP, PLTP, slug, atau provinsi..."
            class="w-full rounded-lg border border-gn-border bg-white pl-9 pr-3 py-2 text-xs text-gn-text focus:outline-none focus:ring-1 focus:ring-gn-deep-forest"
          />
          <svg class="w-4 h-4 text-gn-text-secondary absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
          <button
            v-for="tab in [
              { key: 'all', label: `Semua (${items.length})` },
              { key: 'wkp', label: 'WKP' },
              { key: 'power_plant', label: 'PLTP' },
              { key: 'operation', label: 'Operasional' },
              { key: 'custom', label: 'Custom Dasbor' },
              { key: 'missing', label: 'Belum Ada Foto' },
            ]"
            :key="tab.key"
            type="button"
            @click="activeFilter = tab.key as any"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
            :class="activeFilter === tab.key
              ? 'bg-gn-deep-forest text-white shadow-xs'
              : 'bg-white border border-gn-border text-gn-text-secondary hover:text-gn-text'"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <!-- Media Catalog Grid -->
      <div v-if="filteredItems.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <GNCard
          v-for="item in filteredItems"
          :key="`${item.entity_type}-${item.slug}`"
          class="overflow-hidden flex flex-col justify-between"
        >
          <div>
            <!-- 16:9 Image Preview -->
            <div class="relative aspect-video bg-[#0B1E14] rounded-xl overflow-hidden mb-3.5 border border-gn-border">
              <img
                v-if="item.image_url"
                :src="item.image_url"
                :alt="item.name"
                class="w-full h-full object-cover object-center"
                loading="lazy"
              />
              <div v-else class="w-full h-full flex flex-col items-center justify-center text-white/55 gap-1.5 p-4 text-center">
                <svg class="w-8 h-8 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span class="text-[11px] font-medium">Belum ada foto khusus</span>
              </div>

              <!-- Top Badges -->
              <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                <span
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider shadow-xs"
                  :class="item.entity_type === 'wkp' ? 'bg-gn-deep-forest text-white' : 'bg-[#C9F330] text-[#142608]'"
                >
                  {{ item.entity_type === 'wkp' ? 'WKP' : 'PLTP' }}
                </span>
                <span
                  v-if="item.is_custom"
                  class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500 text-white shadow-xs"
                >
                  Custom Dasbor
                </span>
                <span
                  v-else-if="item.is_inherited"
                  class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-600 text-white shadow-xs"
                >
                  Tersinkron
                </span>
              </div>

              <div v-if="item.capacity_mw" class="absolute bottom-2.5 right-2.5 px-2.5 py-0.5 rounded-full bg-black/55 backdrop-blur-sm text-white text-[11px] font-mono font-semibold">
                {{ item.capacity_mw }} MW
              </div>
            </div>

            <!-- Entity Details -->
            <div class="space-y-1.5">
              <div class="flex items-start justify-between gap-2">
                <h3 class="text-sm font-bold text-gn-text leading-snug line-clamp-1" :title="item.name">
                  {{ item.name }}
                </h3>
                <GNBadge :variant="item.is_operational ? 'emerald' : 'neutral'" size="sm">
                  {{ item.status_label }}
                </GNBadge>
              </div>
              <p class="text-[11px] text-gn-text-secondary line-clamp-1">{{ item.subtitle }}</p>
              <p class="text-[10px] font-mono text-gn-text-secondary/80 truncate">{{ item.slug }}</p>

              <p v-if="item.caption" class="text-[11px] text-gn-text/80 line-clamp-2 pt-1">
                {{ item.caption }}
              </p>

              <div v-if="item.linked_entities.length > 0" class="flex flex-wrap items-center gap-1 pt-1">
                <span class="text-[10px] text-gn-text-secondary font-semibold">Terhubung:</span>
                <span
                  v-for="linkEnt in item.linked_entities.slice(0, 2)"
                  :key="linkEnt.slug"
                  class="px-1.5 py-0.5 rounded bg-gn-bg border border-gn-border text-[10px] text-gn-text font-medium truncate max-w-[160px]"
                >
                  {{ linkEnt.name }}
                </span>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div class="pt-3.5 mt-3.5 border-t border-gn-border flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <GNButton type="button" variant="primary" size="sm" @click="openEditor(item)">
                Ganti / Upload
              </GNButton>
              <button
                v-if="item.is_custom"
                type="button"
                @click="resetToDefault(item)"
                class="px-2.5 py-1.5 rounded-lg border border-gn-border text-xs font-medium text-gn-text-secondary hover:text-red-600 hover:border-red-200 transition-colors cursor-pointer"
              >
                Reset
              </button>
            </div>

            <Link
              :href="item.public_url"
              target="_blank"
              class="text-xs font-semibold text-gn-deep-forest hover:underline shrink-0"
            >
              Pratinjau →
            </Link>
          </div>
        </GNCard>
      </div>

      <GNEmptyState
        v-else
        title="Entitas tidak ditemukan"
        description="Coba ubah kata kunci pencarian atau pilih filter lain untuk melihat daftar WKP & PLTP."
      />
    </div>

    <!-- Upload / Edit Media Modal -->
    <div
      v-if="selectedItem"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4 overflow-y-auto"
      @click.self="closeEditor"
    >
      <div class="bg-white rounded-2xl border border-gn-border shadow-2xl w-full max-w-2xl overflow-hidden my-auto">
        <div class="px-6 py-4 border-b border-gn-border flex items-center justify-between bg-gn-bg/50">
          <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gn-deep-forest">
              {{ selectedItem.entity_type === 'wkp' ? 'Media WKP' : 'Media PLTP' }} · {{ selectedItem.slug }}
            </span>
            <h3 class="text-base font-bold text-gn-text">{{ selectedItem.name }}</h3>
          </div>
          <button
            type="button"
            @click="closeEditor"
            class="p-1.5 rounded-lg text-gn-text-secondary hover:text-gn-text hover:bg-white cursor-pointer"
            aria-label="Tutup modal"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="p-6 space-y-5 max-h-[80vh] overflow-y-auto">
          <!-- Live 16:9 Preview -->
          <div class="aspect-video w-full rounded-xl overflow-hidden bg-[#0B1E14] border border-gn-border relative">
            <img
              v-if="previewSrc"
              :src="previewSrc"
              :alt="selectedItem.name"
              class="w-full h-full object-cover object-center"
            />
            <div v-else class="w-full h-full flex items-center justify-center text-white/50 text-xs">
              Belum ada pratinjau gambar
            </div>
            <div class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-full bg-black/60 text-white text-[10px] font-medium backdrop-blur-xs">
              Tampilan Proporsi 16:9 (Beranda · WKP Explorer · Atlas)
            </div>
          </div>

          <!-- Input Mode Switch -->
          <div class="flex items-center gap-2 border-b border-gn-border pb-3">
            <button
              type="button"
              @click="inputMode = 'upload'"
              class="px-3.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
              :class="inputMode === 'upload' ? 'bg-gn-deep-forest text-white' : 'bg-gn-bg text-gn-text-secondary hover:text-gn-text'"
            >
              Upload Gambar Baru
            </button>
            <button
              type="button"
              @click="inputMode = 'preset'"
              class="px-3.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
              :class="inputMode === 'preset' ? 'bg-gn-deep-forest text-white' : 'bg-gn-bg text-gn-text-secondary hover:text-gn-text'"
            >
              Pilih Galeri / URL
            </button>
          </div>

          <!-- Upload Mode -->
          <div v-if="inputMode === 'upload'" class="space-y-2">
            <label class="block text-xs font-semibold text-gn-text">File Foto (JPG, PNG, atau WebP — Maks. 8 MB)</label>
            <input
              type="file"
              accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
              @change="onFileSelected"
              class="block w-full text-xs text-gn-text file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gn-soft file:text-gn-deep-forest hover:file:bg-gn-emerald/25 border border-gn-border rounded-lg p-1.5 bg-white cursor-pointer"
            />
            <p class="text-[11px] text-gn-text-secondary">
              Foto akan dinormalisasi otomatis ke progresif JPEG resolusi penuh (maks. lebar 1920px) agar tetap tajam &amp; ringan di hero section.
            </p>
          </div>

          <!-- Preset / URL Mode -->
          <div v-else class="space-y-3">
            <div>
              <label class="block text-xs font-semibold text-gn-text mb-1">Path Lokal atau URL Gambar (HTTPS)</label>
              <input
                v-model="presetUrl"
                type="text"
                placeholder="/images/pltp/pltp-wayang-windu.jpg atau https://..."
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-xs text-gn-text bg-white font-mono"
              />
            </div>

            <div>
              <span class="block text-xs font-semibold text-gn-text mb-2">Galeri Terverifikasi GEONUSA</span>
              <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-44 overflow-y-auto p-1">
                <button
                  v-for="preset in presets"
                  :key="preset.raw_url"
                  type="button"
                  @click="choosePreset(preset)"
                  class="group relative aspect-video rounded-lg overflow-hidden border-2 transition-all cursor-pointer"
                  :class="presetUrl === preset.raw_url ? 'border-gn-deep-forest ring-2 ring-gn-emerald/40' : 'border-gn-border hover:border-gn-forest'"
                >
                  <img :src="preset.url" :alt="preset.label" class="w-full h-full object-cover" loading="lazy" />
                  <span class="absolute inset-x-0 bottom-0 px-1.5 py-0.5 bg-black/65 text-white text-[9px] truncate text-left">
                    {{ preset.label }}
                  </span>
                </button>
              </div>
            </div>
          </div>

          <!-- Metadata Fields -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-gn-text mb-1">Keterangan / Caption Foto</label>
              <input
                v-model="captionInput"
                type="text"
                placeholder="Contoh: Fasilitas PLTP di kawasan pegunungan..."
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-xs text-gn-text bg-white"
              />
            </div>
            <div>
              <label class="block text-xs font-semibold text-gn-text mb-1">Sumber / Kredit Dokumentasi</label>
              <input
                v-model="sourceInput"
                type="text"
                placeholder="Contoh: Dokumentasi Lapangan GEONUSA"
                class="w-full rounded-lg border border-gn-border px-3 py-2 text-xs text-gn-text bg-white"
              />
            </div>
          </div>

          <!-- Linked Entity Propagation Toggle -->
          <div v-if="selectedItem.linked_entities.length > 0" class="p-3 rounded-xl bg-gn-soft/60 border border-gn-emerald/25">
            <label class="flex items-start gap-2.5 cursor-pointer select-none">
              <input
                v-model="syncLinked"
                type="checkbox"
                class="mt-0.5 rounded border-gn-border text-gn-deep-forest focus:ring-gn-emerald h-4 w-4"
              />
              <span class="text-xs text-gn-text">
                <strong class="block text-gn-deep-forest">Sinkronkan otomatis ke entitas terhubung</strong>
                <span class="text-[11px] text-gn-text-secondary">
                  Ikut memperbarui foto pada {{ selectedItem.linked_entities.map((e) => e.name).join(', ') }} di seluruh portal.
                </span>
              </span>
            </label>
          </div>

          <div v-if="formError" class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs">
            {{ formError }}
          </div>
        </div>

        <div class="px-6 py-4 border-t border-gn-border bg-gn-bg/50 flex items-center justify-end gap-3">
          <GNButton type="button" variant="outline" size="md" @click="closeEditor">Batal</GNButton>
          <GNButton type="button" variant="primary" size="md" :loading="saving" @click="submitMedia">
            Simpan &amp; Terapkan ke Semua Halaman
          </GNButton>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
