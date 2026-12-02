import type { PortfolioSlideEntry, Tag } from '@/types/portfolio'

/** Release maturity shown as a badge on app cards and pages. */
export type AppStatus = 'planned' | 'alpha' | 'beta' | 'stable'

/** A download or release link shown as a call-to-action button. */
export interface AppDownload {
  label: string
  url: string
  /** Small print under the button, e.g. architecture or distro support. */
  note?: string
}

/** One promotional feature block. `icon` is a Lucide component name. */
export interface AppFeature {
  icon: string
  title: string
  text: string
}

export interface AppItem {
  slug: string
  title: string
  tagline: string
  summary?: string
  status: AppStatus
  /** Honest one-liner qualifying the status badge. */
  statusNote?: string
  platforms?: string[]
  license?: string
  repo?: string
  downloads?: AppDownload[]
  features?: AppFeature[]
  tags?: Tag[]
  images?: PortfolioSlideEntry[]
  /** Shows the "built with AI" note linking to /ai. */
  built_with_ai?: boolean
  body?: string
}
