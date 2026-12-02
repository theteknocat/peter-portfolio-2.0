<script setup lang="ts">
/** Apps index page: intro text plus a card per published app, each opening its detail modal. */
import { usePageData } from '@/composables/usePageData'
import { useSeo } from '@/composables/useSeo'
import { useSectionComponents } from '@/composables/useSectionComponents'
import PageTitle from '@/components/ui/PageTitle.vue'
import ContentCard from '@/components/ui/ContentCard.vue'
import TextSection from '@/components/sections/TextSection.vue'
import AppsListSection from '@/components/apps/AppsListSection.vue'

const { data, error } = await usePageData('apps')

useSeo({
  title: 'Apps — Peter Epp',
  description: 'Free, open source Linux desktop apps by Peter Epp: Airscope and BubbleFairy.',
  path: '/apps',
})

const { resolveSection } = useSectionComponents({
  text: TextSection,
  'apps-list': AppsListSection,
})
</script>

<template>
  <div class="view-container">
    <PageTitle>Apps</PageTitle>
    <ContentCard>
      <p v-if="error">Error: {{ error }}</p>
      <template v-else>
        <component
          v-for="section in data?.sections ?? []"
          :key="(section.content?.slug as string | undefined) ?? section.template"
          :is="resolveSection(section.template)"
          :section="section"
        />
      </template>
    </ContentCard>
  </div>
</template>
