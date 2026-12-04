# peter-portfolio-2.0

Headless portfolio site. Vue 3 SPA frontend consuming a Slim 4 PHP API.
Flat-file content (YAML/Markdown) — no database.

---

## Stack

| Layer    | Technology                                          |
| -------- | --------------------------------------------------- |
| Frontend | Vue 3, TypeScript, Vite, Vue Router, Tailwind CSS 4 |
| Icons    | Simple Icons (tech badges), @lucide/vue (UI icons)  |
| Backend  | Slim 4 (PHP 8.3), PHP-DI, symfony/yaml, phpdotenv   |
| Content  | YAML + Markdown flat files (outside repo)           |
| Dev env  | DDEV (no database container)                        |

---

## Directory Structure

```text
/
├── api/                  PHP backend
│   ├── public/           DDEV docroot — index.php entry point
│   ├── src/
│   │   ├── Handlers/     Route handlers (PageHandler, ManifestHandler, ContentHandler)
│   │   ├── Services/     Business logic (ContentService, ManifestService)
│   │   └── Middleware/   CorsMiddleware
│   ├── layouts/          Page layout YAML files (checked in)
│   ├── composer.json
│   └── .env              Local only — gitignored
│
├── frontend/             Vue 3 SPA
│   ├── public/
│   │   └── images/       Static assets + content images
│   │       └── content/
│   │           └── portfolio/{slug}/   Screenshots for each portfolio item
│   ├── src/
│   │   ├── assets/
│   │   │   ├── css/      main.css — Tailwind + CSS custom properties + base styles
│   │   │   └── logo.png
│   │   ├── components/
│   │   │   ├── layout/   AppHeader, AppFooter, AppNav
│   │   │   ├── ui/       ContentCard, SectionHeading, TechBadge, MarkdownRenderer
│   │   │   ├── portfolio/
│   │   │   ├── articles/
│   │   │   ├── home/
│   │   │   └── clippy/
│   │   ├── composables/  Reusable fetch logic (useContent, useManifest, usePageConfig)
│   │   ├── types/        TypeScript interfaces (portfolio.ts, article.ts, experience.ts, page.ts)
│   │   ├── views/        Route-level components; PageView is the generic list/text page
│   │   ├── router/       index.ts
│   │   ├── App.vue
│   │   ├── main.ts
│   │   └── vite-env.d.ts
│   ├── index.html
│   ├── vite.config.ts
│   ├── tsconfig.json
│   └── package.json
│
├── content/              Gitignored — synced separately via rsync
├── docs/                 Planning and reference documents
└── .ddev/                DDEV config
```

---

## Key Commands

```bash
ddev start                                              # Start dev environment
ddev stop                                               # Stop dev environment
ddev describe                                           # Show URLs and service status

ddev composer install                                   # Install PHP dependencies (runs from api/)
ddev exec --dir /var/www/html/frontend npm install      # Install JS dependencies
ddev exec --dir /var/www/html/frontend npm run build    # Production build
```

**Vite starts automatically with `ddev start`** (`web_extra_daemons` in `.ddev/config.yaml`),
so don't run `npm run dev` by hand. It transpiles only — it does **not** type-check; `vue-tsc`
runs only in `npm run build` / `ddev deploy`. **Type-check as you go:** after finishing a set of
`.ts`/`.vue` changes, run `ddev exec --dir /var/www/html/frontend npx vue-tsc --noEmit`
(fast, no build output; exit 0 + no output = pass). Don't run production builds or
`ddev deploy` unprompted. For local testing, Playwright MCP is set up — use it against the dev URL
(and close the browser after).

**URLs (when running):**

- API: <https://peter-portfolio.ddev.site>
- Vite dev server: <https://peter-portfolio.ddev.site:5173>

---

## Analytics (Umami)

Self-hosted Umami at `https://stats.peter-epp.dev` (server-side config lives outside this repo).
The tracker `<script>` is in `frontend/index.html` with `data-domains="peter-epp.dev,www.peter-epp.dev"`,
so local dev hits are ignored — events can only be verified on the live site after deploy.
Page navigation is tracked automatically; don't call `umami.track()` for pageviews.

- Plain clicks: `data-umami-event="name"` (+ `data-umami-event-<prop>` for properties) in the template.
- Script-driven events (drag, game state): `trackEvent()` from `@/utils/analytics` (SSR/ad-block safe).
- `app-download` (props `app`, `link`) and `app-source` (prop `app`) on the app detail buttons.
- Current events: `clippy-dismiss`, `clippy-summon`, `skills-tier` (prop `tier`), `skills-shuffle`,
  `skills-reset`, `skills-drag`, `skills-solved` (manual puzzle completion only, not Reset).

---

## Build & Rendering (SSG)

- The frontend is prerendered with **vite-ssg**. `npm run build` runs `vue-tsc && vite-ssg build`.
- Output is **flat HTML files** (`dist/portfolio.html`, *not* `dist/portfolio/index.html`) —
  matters for nginx `try_files $uri $uri.html /index.html;`.
- **Page/item body content is baked into the prerendered HTML**, including detail routes.
  `usePageData`/`useContent` (`src/composables/`) are `async` and are `await`-ed directly in
  `<script setup>` (async setup), which requires a `<Suspense>` ancestor and runs during the
  Node-side prerender — see `ExperienceView.vue` for the pattern. There is no
  client-only-hydrated placeholder step; don't reintroduce one without checking this first.
- `frontend/vite.config.ts` drives prerendering beyond the vite-ssg default:
  - `includedRoutes()` — fetches `/api/page/portfolio` and `/api/page/articles` at build time
    and appends `/portfolio/{slug}` and `/articles/{slug}` for every item, so dynamic detail
    routes actually get prerendered (vite-ssg only prerenders static routes by default).
  - `injectStructuredData()` / `injectJsonLd()` — after prerender, fetches page data again and
    writes a `<script type="application/ld+json">` block into each generated HTML's `<head>`:
    schema.org `Person` on `index.html`, `CreativeWork` per portfolio item, `Article` per
    article item.
  - `onFinished()` also writes `sitemap.xml` from the actual prerendered `.html` files found in
    `outDir` (via `htmlRoutes()`), so it can't drift from what was really generated.
  - Both build-time fetchers call `http://localhost/api/page/{page}` directly — they only work
    where the API is reachable at build time (`ddev exec`/CI), not a generic relative `fetch`.
- **Browser-only libraries must not run during the prerender.** For libraries that touch
  `window`/`document` (e.g. `clippyjs`), use a **dynamic `import()` inside `onMounted`**, never
  a top-level import. Type-only imports are fine (erased at build).
- Per-route `<head>` (title/description/canonical/OG/Twitter) comes from the `useSeo` composable
  (`src/composables/useSeo.ts`), built on **`@unhead/vue` pinned to `^2`** — must match the copy
  vite-ssg bundles; a v3 mismatch silently breaks head tags. `robots.txt` is static.
- **Deploy:** `ddev deploy` runs `deploy-content` then `deploy-frontend`
  (`.ddev/commands/host/`). `deploy-frontend` builds with `VITE_OUT_DIR=dist-prod` (keeps prod
  build output separate from the local dev `dist/`) and rsyncs `dist-prod/` to the server's
  `dist/`; `deploy-content` rsyncs `content/` separately. The server runs nginx + PHP-FPM only
  (no Node). **Content-only edits now require a full rebuild + `deploy-frontend`**, not just
  `deploy-content` — content is baked into the prerendered HTML, so rsyncing `content/` alone
  updates the API's source of truth but not the static pages already built from it. See
  `docs/architecture.md` § Build & Deploy.

---

## Source References

### Drupal Theme (the site being rebuilt)

- **Theme:** `../resume-and-portfolio-drupal/docroot/themes/custom/peter_portfolio`
- **Base theme (boilerplate CSS reference):** `../resume-and-portfolio-drupal/docroot/themes/custom/base_theme`
- **Compiled CSS (always check this, not SCSS source):**
  `../resume-and-portfolio-drupal/docroot/themes/custom/peter_portfolio/css/style.css`

The old theme is Bootstrap 5. SCSS variables compile — font sizes become fluid `calc()` via
Bootstrap's RFS system, colours become resolved hex values, etc. The SCSS source gives intent;
`style.css` gives the actual values to port.

### Project Docs

This repo is public. `docs/` is for material that's fine to publish and shows how the work is planned.
Plans, audits or notes with server config, employer/client details, other people's names or anything
else that shouldn't be public go in `.local/docs/` (gitignored, local only).

- `docs/architecture.md` — current structure, key concepts, SEO/SSG, deploy, deferred plans
- `docs/typescript-vue-concepts.md` — TS/Vue concepts checklist (tick off as covered)
- `docs/clippy-companion.md` — Clippy feature: frontend API + Claude API back-end design
- `.local/docs/image-resizing-plan.md` — on-demand image resizing; **until it's deployed, remind Peter of its deploy checklist (nginx rule)**

---

## CSS Architecture

- `src/assets/css/main.css` — single entry point: Google Fonts, Tailwind 4 import,
  CSS custom properties (colour + font tokens), base element styles
- Tailwind `@theme` block extends utilities with project tokens (e.g. `text-accent`, `bg-primary-dark`)
- Component-level decoration (pseudo-elements, clip-path, backdrop-filter) lives in
  `<style scoped>` blocks in each `.vue` file
- No Bootstrap. No utility-only approach — Tailwind for layout/spacing, scoped CSS for decoration.

### CSS Cascade Layer Order

```text
scoped <style> in .vue files        ← always wins (unlayered + attribute specificity)
unlayered global CSS                ← beats all layers (transitions, body state rules, @keyframes)
@layer utilities                    ← Tailwind utilities (flex, p-4, text-xl…)
@layer components                   ← reusable class patterns (.card-link, .nav-link…)
@layer base                         ← element defaults (a, body, h1–h6, p…)
```

### Where to put new styles

| Style type | Where |
| --- | --- |
| CSS custom properties, `@property`, `@font-face` | `tokens.css` or `fonts.css` — unlayered, no layer wrapper |
| Element defaults (`a`, `body`, headings, margins) | `base.css` inside `@layer base` |
| Reusable component classes (`.card-*`, `.btn`, `.tag-list`) | `ui.css` inside `@layer components` |
| One-off component decoration, pseudo-elements, animations | `<style scoped>` in the `.vue` file |
| Page transition classes (`.page-enter-active` etc.) | `transitions.css` — unlayered so they always win |
| JS-toggled body state (`body.modal-open`) | unlayered in the relevant partial |
| `@keyframes` | unlayered (layers don't affect keyframe registration) |

**Tailwind utility override rule:** if a Tailwind utility class isn't winning over a global style, the global style is probably unlayered. Move it to the appropriate `@layer`, or use the `!` prefix (`!flex`) as a last resort.

---

## Content Markdown Bodies

Portfolio/article items *and* page sections (`content/sections/{page}/{slug}.yaml`) that need a
markdown body follow the same convention: the `.yaml` holds only metadata (e.g. `template: text`),
and a sibling `{slug}.md` file holds the prose. `ContentService::getItem()` auto-attaches the
sibling `.md` as the body — `PageHandler` calls the same method for sections as it does for
portfolio/article items, so this applies uniformly across both. Don't inline `body: |-` in the
yaml for markdown content — that pattern only exists for `home-intro.yaml`'s non-markdown `intro`
template. See `content/sections/portfolio/intro.yaml` + `intro.md` for the reference example.

---

## Apps & AI pages

All list/text pages share `PageView.vue` (routes in `router/index.ts` pass `page` as a prop). Page
title/description: `content/pages/{page}.yaml`; sections: `api/layouts/{page}.yaml`.

There's no apps index page: the home `featured-apps` section lists every published app (also the
build's source for app routes/JSON-LD). `/apps/:slug` (modal over HomeView) is driven by
`content/apps/{slug}.yaml` + sibling `.md`, listed in `content/manifests/apps.yaml`. Home cards show `icon` (a file in the app's image folder, served as-is); the AI note names `language`. Promotional detail view is `AppView.vue` (features with Lucide `icon` names
mapped in that file, carousel via `type="apps"`, "built with AI" note). Download buttons point at
GitHub `/releases/latest`, or set `asset: <suffix>` to link that release file directly; `version` and
asset URLs are added by `GitHubReleaseService` (cached in `api/var/cache/github`,
1h, last value kept on failure), never stored in content. `/ai` is a text page from
`content/sections/ai/`. Home gets `featured-apps` via `content/sections/home/featured-apps.yaml`.
Screenshots: `frontend/public/images/content/apps/{slug}/`. Plan: `docs/apps-and-learning-plan.md`.

---

## Content Images

Carousels request resized JPEGs through `contentImageUrl()` (`utils/images.ts`):
`/images/content/{type}/{slug}/{slide-sm|slide}/{name}.jpg`. nginx serves the cached file from
`api/var/cache/images/`, else `ImageHandler` → `ImageResizeService` (Intervention, GD) creates it.
Originals aren't re-checked: `deploy-frontend` clears the cache; locally delete that folder after
replacing a screenshot. Self-check: `api/tests/image_resize_check.php`.

Portfolio item screenshots live in `frontend/public/images/content/portfolio/{slug}/`.

Reference them in the item's YAML with `src` and `alt` — not bare filenames:

```yaml
images:
  - src: my-screenshot.png
    alt: Description of what the screenshot shows
```

---

## Experience Stats (Home Page)

`content/sections/home/experience-stats.yaml` has a `stats` array (numeric badges,
e.g. "32 Issue credits on drupal.org", "2 Open source projects on GitHub"). These
are static values, no live API calls. To refresh them, just ask Claude — no script
to maintain:

- **GitHub count** — `gh repo list --json isPrivate,isFork,isArchived --jq '[.[] | select(.isPrivate==false and .isFork==false and .isArchived==false)] | length'` against the relevant account.
- **drupal.org counts** — check the drupal.org profile page (issue credits, projects contributed to) directly.

Then edit the YAML values by hand.

---

## Icon Conventions

- Simple Icons SVGs (injected via `v-html`) include a `<title>` element that browsers render
  as a native tooltip — always strip it when a custom `v-tooltip` is present.
- Use `stripTitle()` from `@/utils/svg` — never inline the regex in a component.
- Example: `v-html="stripTitle(siDrupal.svg)"`

---

## API Endpoints

```text
GET /api/page/{page}
GET /api/content/{type}/{slug}
GET /api/clippy/quips/{scope}
```

Manifests (e.g. featured portfolio items) are resolved internally by `PageHandler`/`ManifestService`,
not exposed as their own endpoint.

Content path is hardcoded in `api/src/dependencies.php` (`__DIR__ . '/../../content'`), not an env var.

---

## Working with Peter — Important

Peter is using this project to learn TypeScript and Vue 3 Composition API in depth.
The PHP backend is familiar ground. He has Vue 2 / Options API experience, so draw
parallels to that where helpful. The learning focus is Composition API, composables,
TypeScript patterns in Vue, directives, slots, and advanced router usage.

**Always:**

- Build in small, logical pieces — one component or concept at a time
- Explain what each new TypeScript or Vue Composition API feature does when it first appears
- Draw parallels to the Vue 2 Options API (e.g. "`ref()` is like a reactive `data` property")
- Offer to go deeper on any concept before moving on
- Wait for acknowledgment/review before writing the next piece
- Reference `docs/typescript-vue-concepts.md` — tick off concepts as they come up naturally

**Never:**

- Dump a complete component without walking through it
- Use a TypeScript feature silently without noting what it is
- Assume prior knowledge of TS generics, utility types, `defineProps`, composables, etc.

---

## Commit Message Workflow

Peter commits manually — never run `git commit` or `git add` unless explicitly asked.

**`content/` and `frontend/public/images/content/` are gitignored and never committed.**
Content files and portfolio screenshots are synced to the server via rsync separately.
Never include them in a commit message or suggest staging them.

When asked to help draft a commit message:

1. Run `git diff HEAD` to see all pending changes (staged and unstaged)
2. Draft a message following **Conventional Commits** standard:
   - Format: `type(scope): short description`
   - Types: `feat`, `fix`, `chore`, `style`, `refactor`, `docs`, `test`
   - Example: `feat(frontend): add AppHeader component with marble texture`
   - Body optional for non-trivial changes
3. **After drafting the commit message, update `SESSION.md`** to reflect current progress

---

## SESSION.md

Maintain `SESSION.md` in the project root as a running scratchpad (gitignored).
Update it after every commit message request with a one-line entry:

```text
YYYY-MM-DD | <what was done> | <status> | <next step>
```

Keep under 50 lines — summarise older entries rather than accumulating.
On a new session, read SESSION.md first to restore context.

---

## Documentation Standards

### PHP (api/src/)

Use PHPDoc with **Drupal-style indented descriptions** on tags:

```php
/**
 * Brief one-line description.
 *
 * Longer explanation if needed. Wrap at 80 chars.
 *
 * @param string $slug
 *   The content slug to look up.
 * @param bool $includeBody
 *   Whether to include the full markdown body.
 *
 * @return array<string, mixed>
 *   The parsed content data, or an empty array if not found.
 *
 * @throws \RuntimeException
 *   If the content directory is not readable.
 */
```

All classes, public methods, and non-obvious private methods need docblocks.
Use `@throws` whenever an exception can be raised.

### TypeScript / Vue (frontend/src/)

Use **TSDoc** format:

```typescript
/**
 * Brief one-line description.
 *
 * Longer explanation if needed.
 *
 * @param slug - The content slug to look up.
 * @param includeBody - Whether to include the full markdown body.
 * @returns The parsed content data, or null if not found.
 */
```

Composables, exported functions, and non-obvious helpers all need docblocks.
Vue component files: a brief comment at the top of `<script setup>` describing what
the component does is enough — no need to docblock every prop.

---

## Running Code Quality Tools

```bash
# PHP — from project root
ddev exec --dir /var/www/html/api vendor/bin/phpcs
ddev exec --dir /var/www/html/api vendor/bin/phpstan analyse src

# Frontend — type checking and build verification
ddev exec --dir /var/www/html/frontend npm run build
```

The `.ddev/run-phpcs` and `.ddev/run-phpcbf` wrapper scripts are used by the
phpsab VS Code extension. They translate local file paths to container paths and
invoke phpcs/phpcbf with `--dir /var/www/html/api` so the ruleset in `api/phpcs.xml`
is discovered correctly.

PHP coding standard: PSR-12 + Slevomat (strict types, return/param hints, sorted
imports, early exit) + `drupal/coder` Commenting sniffs for Drupal-style docblocks.
Inline `/** @var \Full\ClassName $var */` annotations are allowed (Drupal sub-sniffs
that block them are excluded in `phpcs.xml`).
