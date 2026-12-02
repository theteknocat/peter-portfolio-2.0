<script setup lang="ts">
/** "How I build with AI" page: a single text section sourced from content/sections/ai. */
import { usePageData } from '@/composables/usePageData'
import { useSeo } from '@/composables/useSeo'
import PageTitle from '@/components/ui/PageTitle.vue'
import ContentCard from '@/components/ui/ContentCard.vue'
import TextSection from '@/components/sections/TextSection.vue'

const { data, error } = await usePageData('ai')

useSeo({
  title: 'How I build with AI — Peter Epp',
  description: 'How I use AI coding tools, how I check the results, and what I can and cannot judge myself.',
  path: '/ai',
})
</script>

<template>
  <div class="view-container">
    <PageTitle>How I Build with AI</PageTitle>
    <ContentCard>
      <p v-if="error">Error: {{ error }}</p>
      <TextSection v-for="s in data?.sections ?? []" :key="s.template" :section="s" />
    </ContentCard>
  </div>
</template>
