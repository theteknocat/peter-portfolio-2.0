import type { PortfolioSlideEntry, Tag } from '@/types/portfolio'

/** A download or release link shown as a call-to-action button. */
export interface AppDownload {
  label: string
  url: string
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
  /** Icon filename in the app's image folder; a generic one shows without it. */
  icon?: string
  /** Main programming language, named in the "built with AI" note. */
  language?: string
  /** Latest GitHub release tag, added by the API. */
  version?: string | null
  /** Honest one-liner about how mature the app is. */
  statusNote?: string
  platforms?: string[]
  /** What it needs to run, e.g. architecture or distro support. */
  requirements?: string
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
