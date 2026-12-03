import type { RouteRecordRaw } from 'vue-router'

const PageView = () => import('@/views/PageView.vue')

/**
 * Route for a list/text page rendered by PageView. Title and description come
 * from `content/pages/{page}.yaml`, the sections from `api/layouts/{page}.yaml`.
 */
const page = (path: string, name: string): RouteRecordRaw => ({
  path,
  component: PageView,
  props: { page: name },
  meta: { transition: 'page' },
})

/**
 * Same page plus a modal detail route (`/{path}/:slug`). The background page
 * is PageView; `props` is per named view, so the modal view takes none.
 */
const pageWithModal = (
  path: string,
  name: string,
  modal: RouteRecordRaw['component'],
): RouteRecordRaw => ({
  path: `${path}/:slug`,
  components: { default: PageView, modal },
  props: { default: { page: name }, modal: false },
  meta: { modal: true },
})

export const routes: RouteRecordRaw[] = [
  {
    path: '/',
    component: () => import('@/views/HomeView.vue'),
    meta: { transition: 'page' },
  },
  // Apps are listed on the home page only, so their modal sits over HomeView.
  // The /apps redirect is where closing a directly-loaded app modal lands.
  {
    path: '/apps/:slug',
    components: {
      default: () => import('@/views/HomeView.vue'),
      modal: () => import('@/views/AppView.vue'),
    },
    meta: { modal: true },
  },
  { path: '/apps', redirect: '/' },
  page('/ai', 'ai'),
  page('/portfolio', 'portfolio'),
  pageWithModal('/portfolio', 'portfolio', () => import('@/views/PortfolioItemView.vue')),
  page('/articles', 'articles'),
  pageWithModal('/articles', 'articles', () => import('@/views/ArticleView.vue')),
  page('/experience', 'experience'),
  {
    // Catch-all 404 — matches anything the routes above don't.
    path: '/:pathMatch(.*)*',
    component: () => import('@/views/NotFoundView.vue'),
    meta: { transition: 'page' },
  },
]
