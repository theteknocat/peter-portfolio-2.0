<script setup lang="ts">
/** Small pill showing an app's release status (planned / alpha / beta / stable). */
import type { AppStatus } from '@/types/app'

defineProps<{ status: AppStatus }>()
</script>

<template>
  <span class="status-badge" :data-status="status">{{ status }}</span>
</template>

<style scoped>
.status-badge {
  display: inline-block;
  padding: 0.1rem 0.6rem;
  font-family: var(--font-mono);
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  border: 1px solid var(--color-primary-light);
  color: var(--color-primary-light);
}

.status-badge[data-status='planned'],
.status-badge[data-status='alpha'] {
  border-color: var(--color-border);
  color: var(--color-text);
}

.status-badge[data-status='beta'] {
  border-color: var(--color-accent);
  color: var(--color-accent);
}
</style>
