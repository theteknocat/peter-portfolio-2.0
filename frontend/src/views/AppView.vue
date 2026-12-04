<script setup lang="ts">
/**
 * App detail, rendered in the modal outlet. A promotional page rather than a
 * README: hero with tech tags and download buttons, facts panel, screenshot carousel,
 * feature blocks, practical notes (markdown body) and a link to the "built with AI" page.
 */
import { inject, type Component } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import {
  Bell, Code, Database, Download, ExternalLink, Gauge, Globe, KeyRound, ListFilter, MessagesSquare, Palette,
  Paperclip, Radar, ScrollText, Search, ShieldCheck, Sparkles, Stethoscope, Waves,
} from '@lucide/vue'
import { useContent } from '@/composables/useContent'
import type { AppItem } from '@/types/app'
import MarkdownRenderer from '@/components/ui/MarkdownRenderer.vue'
import TechBadge from '@/components/ui/TechBadge.vue'
import PortfolioCarousel from '@/components/portfolio/PortfolioCarousel.vue'

const slug = useRoute().params.slug as string

const { data, error } = await useContent<AppItem>('apps', slug)

inject<() => void>('signalModalReady', () => {})()

// Lucide components usable as a feature `icon` in YAML. Add an import and an
// entry here when a new app needs a different one; unknown names get Sparkles.
const featureIcons: Record<string, Component> = {
  Bell, Database, Gauge, Globe, KeyRound, ListFilter, MessagesSquare, Palette, Paperclip, Radar, ScrollText,
  Search, ShieldCheck, Stethoscope, Waves,
}
</script>

<template>
  <div class="modal-content">
    <p v-if="error">Error: {{ error }}</p>
    <template v-else-if="data">
      <header class="app-hero">
        <div class="flex flex-wrap items-center justify-between gap-x-4 mb-2">
          <h2 class="app-title m-0">{{ data.title }}</h2>
          <ul v-if="data.tags?.length" class="tag-list m-0">
            <TechBadge v-for="tag in data.tags" :key="tag.label" :tag="tag" :icon-only="true" />
          </ul>
        </div>
        <div class="app-intro">
          <p class="app-tagline">{{ data.tagline }}</p>
          <div class="app-actions">
            <a
              v-for="(d, i) in data.downloads ?? []"
              :key="d.url"
              :href="d.url"
              class="btn shape-chamfer shape-jitter app-btn"
              data-umami-event="app-download"
              :data-umami-event-app="slug"
              :data-umami-event-link="d.label"
              target="_blank"
              rel="noopener noreferrer"
            >
              <component :is="i === 0 ? Download : ExternalLink" :size="16" aria-hidden="true" />
              {{ d.label }} {{ i === 0 ? data.version : '' }}
            </a>
            <a
              v-if="data.repo"
              :href="data.repo"
              class="btn shape-chamfer shape-jitter app-btn"
              data-umami-event="app-source"
              :data-umami-event-app="slug"
              target="_blank"
              rel="noopener noreferrer"
            >
              <Code :size="16" aria-hidden="true" />
              View source
            </a>
          </div>
        </div>
      </header>

      <dl class="app-facts shape-cove">
        <div v-if="data.platforms?.length">
          <dt>Platform</dt>
          <dd>{{ data.platforms.join(', ') }}</dd>
        </div>
        <div v-if="data.requirements">
          <dt>Requires</dt>
          <dd>{{ data.requirements }}</dd>
        </div>
        <div v-if="data.license">
          <dt>Licence</dt>
          <dd>{{ data.license }}, free and open source</dd>
        </div>
        <div v-if="data.statusNote">
          <dt>Stability</dt>
          <dd>{{ data.statusNote }}</dd>
        </div>
      </dl>

      <PortfolioCarousel v-if="data.images?.length" :images="data.images" :slug="slug" type="apps" />

      <ul v-if="data.features?.length" class="feature-grid">
        <li v-for="f in data.features" :key="f.title" class="feature shape-cove">
          <div class="feature-heading">
            <h3>{{ f.title }}</h3>
            <component :is="featureIcons[f.icon] ?? Sparkles" :size="28" aria-hidden="true" />
          </div>
          <p>{{ f.text }}</p>
        </li>
      </ul>

      <MarkdownRenderer v-if="data.body" :content="data.body" />

      <aside v-if="data.built_with_ai" class="ai-note">
        <h3>Built with AI, and checked</h3>
        <p>
          Every line of {{ data.title }} was written by Claude Code, but I decide what it does, test it myself, and
          run regular code audits that I publish in the repo. I haven't had a human {{ data.language }} developer
          review it yet, and I say so.
          <RouterLink to="/ai">Here's how I work with AI.</RouterLink>
        </p>
      </aside>
    </template>
  </div>
</template>

<style scoped>
@reference "tailwindcss";

.modal-content {
  color: var(--color-text);
}

.app-hero {
  margin-bottom: 1.5rem;
}

.app-title {
  font-family: var(--font-display);
  font-weight: normal;
  font-size: calc(1.6rem + 2vw);
  color: var(--color-accent-light);
}

.app-tagline {
  margin: 0;
  font-size: 1.2rem;
  color: var(--color-text-light);
}

.app-intro {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-top: 0.5rem;
}

.app-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.75rem;
}

/* Beside the tagline once there's room: the text wraps, the buttons don't. */
@media (width >= theme(--breakpoint-lg)) {
  .app-intro {
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
  }
  .app-actions {
    flex-shrink: 0;
    flex-wrap: nowrap;
  }
}

.app-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
  gap: 1rem 1.5rem;
  margin: 0 0 1.5rem;
  padding: 1.25rem 1.5rem;
  --cove-r: 14px;
  --shape-fill: var(--color-bg-dark);
  --shape-border: var(--color-border);
}

.app-facts dt {
  font-family: var(--font-mono);
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--color-primary-light);
}

.app-facts dd {
  margin: 0.35rem 0 0;
  font-size: 0.9rem;
}

.app-btn {
  padding: 0.4rem 0.75rem;
  font-size: 0.85rem;
  white-space: nowrap;
}

.feature-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
  margin: 2rem 0;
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
  /* Cove corners like the modal, and no jitter or hover: these aren't clickable. */
  --cove-r: 14px;
  --shape-fill: var(--color-bg-dark);
  --shape-border: var(--color-border);
}

.feature-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.5rem;
}

.feature svg {
  flex-shrink: 0;
  color: var(--color-primary-light);
}

.feature h3 {
  margin: 0;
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
</style>
