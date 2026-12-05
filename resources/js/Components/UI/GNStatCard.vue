<script setup lang="ts">
withDefaults(
  defineProps<{
    label: string
    value: string | number
    subtext?: string
    unit?: string
    status?: string
    provenance?: string
  }>(),
  {}
)
</script>

<template>
  <div class="p-6 bg-white rounded-[24px] shadow-[0_6px_28px_rgba(20,38,8,0.04),0_1px_3px_rgba(20,38,8,0.02)] hover:shadow-[0_14px_36px_rgba(130,184,46,0.12)] hover:-translate-y-0.5 transition-all duration-300">
    <div class="flex items-center justify-between mb-2.5">
      <span class="text-xs font-medium text-[#5A6B58] uppercase tracking-wider font-mono">{{ label }}</span>
      <span v-if="provenance" class="text-2xs px-2.5 py-0.5 rounded-full bg-[#F4FCE3] text-[#4D7C0F] font-mono font-semibold">
        {{ provenance }}
      </span>
    </div>

    <div class="flex items-baseline gap-1.5">
      <span class="font-display text-2xl sm:text-3xl font-semibold tracking-tight tabular-nums text-[#111C10]">{{ value }}</span>
      <span v-if="unit" class="text-sm font-semibold text-geonusa-muted">{{ unit }}</span>
    </div>

    <p v-if="subtext" class="text-xs text-geonusa-muted mt-2 leading-relaxed">
      {{ subtext }}
    </p>
  </div>
</template>

