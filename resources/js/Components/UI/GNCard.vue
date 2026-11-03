<script setup lang="ts">
withDefaults(
  defineProps<{
    hoverable?: boolean
    compact?: boolean
  }>(),
  {
    hoverable: false,
    compact: false,
  }
)
</script>

<template>
  <div
    class="bg-white border border-gn-border rounded-xl shadow-xs transition-all duration-200"
    :class="[
      hoverable ? 'hover:border-gn-deep-forest/30 hover:shadow-gn-md cursor-pointer' : '',
      compact ? 'p-4' : 'p-6'
    ]"
  >
    <div v-if="$slots.header" class="border-b border-gn-border pb-4 mb-4">
      <slot name="header" />
    </div>

    <slot />

    <div v-if="$slots.footer" class="border-t border-gn-border pt-4 mt-4">
      <slot name="footer" />
    </div>
  </div>
</template>

