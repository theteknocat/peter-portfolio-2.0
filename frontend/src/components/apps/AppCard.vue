<script setup lang="ts">
/**
 * Promotional card for an app: screenshot, name, tagline and status.
 * Links to the modal route `/apps/:slug`.
 */
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { AppItem } from '@/types/app'
import type { PortfolioImage } from '@/types/portfolio'
import StatusBadge from '@/components/apps/StatusBadge.vue'
import TechBadge from '@/components/ui/TechBadge.vue'

const props = defineProps<{ item: AppItem }>()

// A group slide has no `src` of its own, so fall back to its first image.
const cover = computed<PortfolioImage | undefined>(() => {
  const first = props.item.images?.[0]
  if (!first) return undefined
  return 'images' in first ? first.images[0] : first
})
</script>

<template>
  <RouterLink :to="`/apps/${item.slug}`" class="card-link app-card flex flex-col shape-chamfer shape-jitter">
    <img
      v-if="cover"
      :src="`/images/content/apps/${item.slug}/${cover.src}`"
      :alt="cover.alt"
      class="app-cover"
      loading="lazy"
    />
    <div class="flex items-center justify-between gap-3 mb-2">
      <h2 class="card-title m-0">{{ item.title }}</h2>
      <StatusBadge :status="item.status" />
    </div>
    <p class="card-summary grow">{{ item.tagline }}</p>
    <ul v-if="item.tags?.length" class="tag-list justify-center mt-3">
      <TechBadge v-for="tag in item.tags" :key="tag.label" :tag="tag" />
    </ul>
  </RouterLink>
</template>

<style scoped>
.app-cover {
  width: 100%;
  aspect-ratio: 16 / 10;
  object-fit: cover;
  object-position: top;
  margin-bottom: 1rem;
  border: 1px solid var(--color-border);
}
</style>
