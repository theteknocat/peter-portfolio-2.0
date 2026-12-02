<script setup lang="ts">
/**
 * Generic list/text page: fetches `/api/page/{page}`, sets the document head
 * and heading from the page's `content/pages/{page}.yaml` metadata, and renders
 * each resolved section through the shared template registry below.
 *
 * `page` arrives as a route prop (not read from `route.meta`) so it stays fixed
 * while a modal route is open on top: the background page stays mounted, but
 * the active route record, and its meta, changes underneath it.
 */
import { usePageData } from '@/composables/usePageData'
import { useSeo } from '@/composables/useSeo'
import { useSectionComponents } from '@/composables/useSectionComponents'
import PageTitle from '@/components/ui/PageTitle.vue'
import ContentCard from '@/components/ui/ContentCard.vue'
import TextSection from '@/components/sections/TextSection.vue'
import AppsListSection from '@/components/apps/AppsListSection.vue'
import ArticleListSection from '@/components/articles/ArticleListSection.vue'
import ExperienceTimelineSection from '@/components/experience/ExperienceTimelineSection.vue'
import PortfolioListSection from '@/components/portfolio/PortfolioListSection.vue'

const props = defineProps<{ page: string }>()

const { data, error } = await usePageData(props.page)

// Without a content/pages file the page still works: capitalised name, no description.
const title = data.value?.meta?.title ?? props.page.charAt(0).toUpperCase() + props.page.slice(1)

useSeo({
  title: `${title} — Peter Epp`,
  description: data.value?.meta?.description ?? '',
  path: `/${props.page}`,
})

const { resolveSection } = useSectionComponents({
  text: TextSection,
  'apps-list': AppsListSection,
  'article-list': ArticleListSection,
  'experience-timeline': ExperienceTimelineSection,
  'portfolio-list': PortfolioListSection,
})
</script>

<template>
  <div class="view-container">
    <PageTitle>{{ title }}</PageTitle>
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
