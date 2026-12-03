<script setup lang="ts">
/**
 * Apps section for the home page, the only listing of apps. Items are resolved
 * server-side from the apps manifest.
 */
import type { ResolvedSection } from '@/types/page'
import type { AppItem } from '@/types/app'
import { AppWindow } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import ContentCard from '@/components/ui/ContentCard.vue'
import AppCard from '@/components/apps/AppCard.vue'

const props = defineProps<{ section: ResolvedSection }>()

const items = (props.section.items ?? []) as unknown as AppItem[]
</script>

<template>
  <section class="home-featured-apps">
    <ContentCard>
      <h2 class="flex items-center gap-x-2 mb-4">
        <AppWindow :size="24" />
        {{ (props.section.content?.title as string | undefined) ?? 'Apps' }}
      </h2>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <AppCard v-for="item in items" :key="item.slug" :item="item" />
      </div>
      <p class="mt-4 mb-0 text-sm">
        Free, open source, and built with AI openly and carefully.
        <RouterLink to="/ai">Here's how I work with it.</RouterLink>
      </p>
    </ContentCard>
  </section>
</template>
