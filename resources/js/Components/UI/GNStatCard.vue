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
  <div class="p-5 bg-white border border-gn-border rounded-xl shadow-xs">
    <div class="flex items-center justify-between mb-2">
      <span class="text-xs font-medium text-gn-text-secondary uppercase tracking-wider">{{ label }}</span>
      <span v-if="provenance" class="text-2xs px-1.5 py-0.5 rounded bg-gn-bg text-gn-text-secondary border border-gn-border font-mono">
        {{ provenance }}
      </span>
    </div>

    <div class="flex items-baseline gap-1.5">
      <span class="text-2xl font-bold tracking-tight text-gn-text">{{ value }}</span>
      <span v-if="unit" class="text-sm font-medium text-gn-text-secondary">{{ unit }}</span>
    </div>

    <p v-if="subtext" class="text-xs text-gn-text-secondary mt-1.5">
      {{ subtext }}
    </p>
  </div>
</template>

