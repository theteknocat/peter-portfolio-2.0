<script setup lang="ts">
/** Apps list section: the manifest-driven grid of app cards on /apps. */
import { computed } from 'vue'
import type { ResolvedSection } from '@/types/page'
import type { AppItem } from '@/types/app'
import AppCard from '@/components/apps/AppCard.vue'

const props = defineProps<{ section: ResolvedSection }>()

const items = computed(() => (props.section.items ?? []) as unknown as AppItem[])
</script>

<template>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <AppCard v-for="item in items" :key="item.slug" :item="item" />
  </div>
</template>
