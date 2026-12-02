<script setup lang="ts">
/**
 * App detail, rendered in the modal outlet. A promotional page rather than a
 * README: hero with download buttons, feature blocks, screenshot carousel,
 * practical notes (markdown body) and a link to the "built with AI" page.
 */
import { inject, type Component } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import {
  Bell, Code, Download, ExternalLink, ListFilter, MessagesSquare, Palette,
  Paperclip, Radar, Search, ShieldCheck, Sparkles, Stethoscope, Waves,
} from '@lucide/vue'
import { useContent } from '@/composables/useContent'
import type { AppItem } from '@/types/app'
import MarkdownRenderer from '@/components/ui/MarkdownRenderer.vue'
import TechBadge from '@/components/ui/TechBadge.vue'
import PortfolioCarousel from '@/components/portfolio/PortfolioCarousel.vue'
import StatusBadge from '@/components/apps/StatusBadge.vue'

const slug = useRoute().params.slug as string

const { data, error } = await useContent<AppItem>('apps', slug)

inject<() => void>('signalModalReady', () => {})()

// Lucide components usable as a feature `icon` in YAML. Add an import and an
// entry here when a new app needs a different one; unknown names get Sparkles.
const featureIcons: Record<string, Component> = {
  Bell, ListFilter, MessagesSquare, Palette, Paperclip, Radar, Search, ShieldCheck, Stethoscope, Waves,
}
</script>

<template>
  <div class="modal-content">
    <p v-if="error">Error: {{ error }}</p>
    <template v-else-if="data">
      <header class="app-hero">
        <h2 class="app-title m-0">{{ data.title }}</h2>
        <p class="app-tagline">{{ data.tagline }}</p>
        <p class="app-meta">
          <StatusBadge :status="data.status" />
          <span v-if="data.statusNote">{{ data.statusNote }}</span>
        </p>
        <div class="app-actions">
          <div v-for="(d, i) in data.downloads ?? []" :key="d.url" class="app-action">
            <a
              :href="d.url"
              class="btn shape-chamfer shape-jitter app-btn"
              :class="{ 'app-btn--primary': i === 0 }"
              :data-umami-event="'app-download'"
              :data-umami-event-app="slug"
              :data-umami-event-link="d.label"
              target="_blank"
              rel="noopener noreferrer"
            >
              <component :is="i === 0 ? Download : ExternalLink" :size="18" aria-hidden="true" />
              {{ d.label }}
            </a>
            <small v-if="d.note">{{ d.note }}</small>
          </div>
          <div v-if="data.repo" class="app-action">
            <a
              :href="data.repo"
              class="btn shape-chamfer shape-jitter app-btn"
              :data-umami-event="'app-source'"
              :data-umami-event-app="slug"
              target="_blank"
              rel="noopener noreferrer"
            >
              <Code :size="18" aria-hidden="true" />
              View source
            </a>
            <small v-if="data.license">{{ data.license }} licensed, free and open source</small>
          </div>
        </div>
      </header>

      <ul v-if="data.features?.length" class="feature-grid">
        <li v-for="f in data.features" :key="f.title" class="feature shape-chamfer shape-jitter">
          <component :is="featureIcons[f.icon] ?? Sparkles" :size="28" aria-hidden="true" />
          <h3>{{ f.title }}</h3>
          <p>{{ f.text }}</p>
        </li>
      </ul>

      <PortfolioCarousel v-if="data.images?.length" :images="data.images" :slug="slug" type="apps" />

      <MarkdownRenderer v-if="data.body" :content="data.body" />

      <aside v-if="data.built_with_ai" class="ai-note">
        <h3>Built with AI, and checked</h3>
        <p>
          Every line of {{ data.title }} was written by Claude Code, but I decide what it does, test it on my own
          machine, and run regular code audits that I publish in the repo. I haven't had a human Rust developer
          review it yet, and I say so.
          <RouterLink to="/ai">Here's how I work with AI.</RouterLink>
        </p>
      </aside>

      <ul v-if="data.tags?.length" class="tag-list modal-tags">
        <TechBadge v-for="tag in data.tags" :key="tag.label" :tag="tag" />
      </ul>
    </template>
  </div>
</template>

<style scoped>
@reference "tailwindcss";

.modal-content {
  color: var(--color-text);
}

.app-hero {
  margin-bottom: 2rem;
}

.app-title {
  font-family: var(--font-display);
  font-weight: normal;
  font-size: calc(1.6rem + 2vw);
  color: var(--color-accent-light);
}

.app-tagline {
  margin: 0.5rem 0 1rem;
  font-size: 1.2rem;
  color: var(--color-text-light);
}

.app-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
  margin: 0 0 1.5rem;
  font-size: 0.9rem;
}

.app-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem 1.5rem;
}

.app-action {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 0.35rem;
}

.app-action small {
  font-size: 0.75rem;
}

.app-btn {
  padding: 0.6rem 1rem;
  font-size: 1rem;
}

/* The main call to action gets the fill so it reads as the one to press. */
.app-btn--primary {
  --shape-fill: var(--color-primary-darker);
  color: var(--color-accent-light);
}

.feature-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
  margin: 0 0 2rem;
  padding: 0;
  list-style: none;
}

@media (width >= theme(--breakpoint-md)) {
  .feature-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (width >= theme(--breakpoint-xl)) {
  .feature-grid { grid-template-columns: repeat(3, 1fr); }
}

.feature {
  /* Cancel base.css `li + li` top margin, which would knock every box but the first out of line in the grid. */
  margin: 0;
  padding: 1.25rem 1.5rem;
  /* Chamfered corners via the shared shape utilities, same look as the cards. */
  --chamfer: 14px;
  --shape-fill: var(--color-primary-dark);
  --shape-border: var(--color-primary);
}

.feature svg {
  color: var(--color-primary-light);
}

.feature h3 {
  margin: 0.5rem 0 0.25rem;
  font-size: 1.1rem;
  color: var(--color-accent-light);
}

.feature p {
  margin: 0;
  font-size: 0.9rem;
}

.ai-note {
  margin-block: 2rem;
  padding: 1rem 1.25rem;
  border-left: 3px solid var(--color-primary);
  background: rgba(0, 45, 22, 0.35);
}

.ai-note h3 {
  margin: 0 0 0.5rem;
  font-size: 1.05rem;
}

.ai-note p {
  margin: 0;
  font-size: 0.9rem;
}

.modal-tags {
  justify-content: center;
  margin-top: 1.5rem;
}
</style>
