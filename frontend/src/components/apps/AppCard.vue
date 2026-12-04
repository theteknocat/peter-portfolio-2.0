<script setup lang="ts">
/**
 * Software-store style row for an app: icon, name, version, tagline and tech
 * tags. Links to the modal route `/apps/:slug`.
 */
import { RouterLink } from 'vue-router'
import { AppWindow, ChevronRight } from '@lucide/vue'
import type { AppItem } from '@/types/app'
import TechBadge from '@/components/ui/TechBadge.vue'

defineProps<{ item: AppItem }>()
</script>

<template>
  <RouterLink :to="`/apps/${item.slug}`" class="card-link app-card shape-chamfer shape-jitter">
    <div class="app-row">
      <!-- Served as-is: icons are small, and resizing to JPEG would lose transparency. -->
      <img v-if="item.icon" :src="`/images/content/apps/${item.slug}/${item.icon}`" alt="" class="app-icon" />
      <AppWindow v-else class="app-icon" :stroke-width="1.25" aria-hidden="true" />
      <div class="app-head flex flex-wrap items-baseline justify-between gap-x-3">
        <h3 class="card-title m-0">{{ item.title }}</h3>
        <span v-if="item.version" class="app-version">{{ item.version }}</span>
      </div>
      <div class="app-text">
        <p class="card-summary m-0">{{ item.tagline }}</p>
        <ul v-if="item.tags?.length" class="tag-list mt-2">
          <TechBadge v-for="tag in item.tags" :key="tag.label" :tag="tag" />
        </ul>
      </div>
      <ChevronRight class="app-go" :size="22" aria-hidden="true" />
    </div>
  </RouterLink>
</template>

<style scoped>
/* A container query, because the card's width depends on the home layout more than the viewport. */
.app-card {
  container-type: inline-size;
}

.app-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  grid-template-areas: 'icon head' 'text text';
  align-items: center;
  gap: 0.5rem 0.75rem;
}

.app-icon {
  grid-area: icon;
  width: 3rem;
  height: 3rem;
  color: var(--color-primary-light);
}

.app-head {
  grid-area: head;
}

.app-text {
  grid-area: text;
}

.app-version {
  font-family: var(--font-mono);
  font-size: 0.75rem;
}

.app-go {
  display: none;
  grid-area: go;
  color: var(--color-accent);
}

@container (min-width: 28rem) {
  .app-row {
    grid-template-columns: auto minmax(0, 1fr) auto;
    grid-template-areas: 'icon head go' 'icon text go';
    column-gap: 1rem;
    row-gap: 0.25rem;
  }

  .app-icon {
    width: 4rem;
    height: 4rem;
  }

  .app-go {
    display: block;
  }
}
</style>
