<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    title: string
    description?: string
    icon?: string
    actionText?: string
    actionHref?: string
  }>(),
  {
    title: 'Data Belum Tersedia',
    description: 'Informasi geospasial dan teknis untuk wilayah ini belum diverifikasi atau dipublikasikan dalam repositori resmi GEONUSA.',
  }
)
</script>

<template>
  <div class="flex flex-col items-center justify-center text-center p-8 sm:p-12 rounded-[26px] bg-white shadow-[0_6px_28px_rgba(20,38,8,0.04)]">
    <div class="w-12 h-12 rounded-2xl bg-[#F4FCE3] flex items-center justify-center text-[#5C9A11] mb-4">
      <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
      </svg>
    </div>

    <h3 class="text-base font-semibold text-[#111C10] mb-1">{{ title }}</h3>
    <p class="text-sm text-[#5A6B58] max-w-md mb-6 leading-relaxed">{{ description }}</p>

    <div v-if="$slots.action || actionText" class="flex gap-3">
      <slot name="action">
        <a
          v-if="actionHref"
          :href="actionHref"
          class="inline-flex items-center px-5 py-2.5 text-xs font-semibold rounded-full text-[#142608] bg-[#C9F330] hover:bg-[#BAE622] transition-colors"
        >
          {{ actionText }}
        </a>
      </slot>
    </div>
  </div>
</template>

