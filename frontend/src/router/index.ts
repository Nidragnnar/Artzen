import { createRouter, createWebHistory, type RouteLocationNormalized } from 'vue-router'
import { i18n } from '@/i18n'
import { useSessionStore } from '@/stores/session'

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    requiresAuth?: boolean
    guestOnly?: boolean
  }
}

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      component: () => import('@/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'overview',
          component: () => import('@/features/dashboard/OverviewPage.vue'),
          meta: { title: 'nav.overview' },
        },
        {
          path: 'settings',
          name: 'settings',
          component: () => import('@/features/settings/SettingsPage.vue'),
          meta: { title: 'settings.title' },
        },
      ],
    },
    {
      path: '/',
      component: () => import('@/layouts/AuthLayout.vue'),
      meta: { guestOnly: true },
      children: [
        {
          path: 'login',
          name: 'login',
          component: () => import('@/features/auth/LoginPage.vue'),
          meta: { title: 'auth.login.title' },
        },
        {
          path: 'register',
          name: 'register',
          component: () => import('@/features/auth/RegisterPage.vue'),
          meta: { title: 'auth.register.title' },
        },
      ],
    },
    {
      path: '/status',
      name: 'system-status',
      component: () => import('@/features/system-status/SystemStatusPage.vue'),
      meta: { title: 'status.title' },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/features/errors/NotFoundPage.vue'),
      meta: { title: 'errors.notFoundTitle' },
    },
  ],
})

// Só aceita redirecionamento interno (evita redirecionar para outro site)
export function safeRedirect(value: unknown): string {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') ? value : '/'
}

export async function authGuard(to: RouteLocationNormalized) {
  const session = useSessionStore()
  const needsSession = to.matched.some((r) => r.meta.requiresAuth || r.meta.guestOnly)

  if (needsSession) {
    try {
      await session.init()
    } catch {
      // API fora do ar: a tela de status mostra o que está falhando
      return { name: 'system-status' }
    }
  }

  if (to.matched.some((r) => r.meta.requiresAuth) && !session.isAuthenticated) {
    return { name: 'login', query: to.fullPath === '/' ? {} : { redirect: to.fullPath } }
  }

  if (to.matched.some((r) => r.meta.guestOnly) && session.isAuthenticated) {
    return safeRedirect(to.query.redirect)
  }

  return true
}

router.beforeEach(authGuard)

router.afterEach((to) => {
  const key = to.meta.title
  document.title = key ? `${i18n.global.t(key)} · ArtistHub` : 'ArtistHub'
})
