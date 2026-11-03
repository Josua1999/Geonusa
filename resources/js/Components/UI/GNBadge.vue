<script setup lang="ts">
import { computed } from 'vue'
import type { DevelopmentStatus, VerificationStatus, AccessLevel } from '@/Types'

const props = withDefaults(
  defineProps<{
    status?: DevelopmentStatus | VerificationStatus | AccessLevel | string
    type?: 'status' | 'verification' | 'access' | 'custom'
    variant?: 'default' | 'outline'
  }>(),
  {
    type: 'status',
    variant: 'default',
  }
)

const labelMap: Record<string, string> = {
  // Development Status
  identification: 'Identification',
  preliminary_survey: 'Preliminary Survey',
  exploration: 'Exploration',
  feasibility_study: 'Feasibility Study',
  development: 'Development',
  construction: 'Construction',
  operation: 'Operation',
  inactive: 'Inactive',
  unverified: 'Unverified',
  // Verification Status
  official: 'Official Source',
  verified: 'GEONUSA Verified',
  reviewed: 'Under Review',
  estimated: 'Estimated Data',
  conceptual: 'Conceptual Data',
  restricted: 'Restricted Access',
  // Access Level
  public: 'Public',
  registered: 'Registered Only',
  researcher: 'Researcher',
  partner: 'Partner',
}

const colorConfig = computed(() => {
  const s = props.status?.toLowerCase() || ''

  if (s === 'operation' || s === 'official') {
    return {
      bg: 'bg-emerald-50 text-emerald-800 border-emerald-200',
      dot: 'bg-emerald-600',
    }
  }
  if (s === 'construction' || s === 'verified' || s === 'development') {
    return {
      bg: 'bg-teal-50 text-teal-800 border-teal-200',
      dot: 'bg-teal-600',
    }
  }
  if (s === 'exploration' || s === 'feasibility_study' || s === 'reviewed') {
    return {
      bg: 'bg-blue-50 text-blue-800 border-blue-200',
      dot: 'bg-blue-600',
    }
  }
  if (s === 'preliminary_survey' || s === 'identification') {
    return {
      bg: 'bg-indigo-50 text-indigo-800 border-indigo-200',
      dot: 'bg-indigo-600',
    }
  }
  if (s === 'estimated' || s === 'unverified') {
    return {
      bg: 'bg-amber-50 text-amber-800 border-amber-200',
      dot: 'bg-amber-500',
    }
  }
  if (s === 'restricted' || s === 'inactive') {
    return {
      bg: 'bg-zinc-100 text-zinc-700 border-zinc-200',
      dot: 'bg-zinc-500',
    }
  }

  return {
    bg: 'bg-gray-100 text-gray-700 border-gray-200',
    dot: 'bg-gray-400',
  }
})

const displayLabel = computed(() => {
  if (!props.status) return '—'
  return labelMap[props.status] || props.status.replace(/_/g, ' ')
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border"
    :class="colorConfig.bg"
  >
    <span class="w-1.5 h-1.5 rounded-full" :class="colorConfig.dot"></span>
    <slot>{{ displayLabel }}</slot>
  </span>
</template>

