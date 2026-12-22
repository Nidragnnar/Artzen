import { createRouter, createWebHistory, type RouteLocationNormalized } from 'vue-router'
import { i18n } from '@/i18n'
import { useSessionStore } from '@/stores/session'
import type { WorkspacePermission } from '@/types/api'

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    requiresAuth?: boolean
    guestOnly?: boolean
    // Item da navegação que fica ativo (páginas de detalhe)
    nav?: string
    // Página só para quem tem a permissão (o layout volta ao início sem ela)
    permission?: WorkspacePermission
    // Funciona logado ou não, mas precisa saber se há sessão
    optionalAuth?: boolean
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
        // "/" é a página inicial pública (servidor); dentro do app, leva ao painel
        { path: '', redirect: { name: 'overview' } },
        {
          path: 'dashboard',
          name: 'overview',
          component: () => import('@/features/dashboard/OverviewPage.vue'),
          meta: { title: 'nav.overview' },
        },
        {
          path: 'studios',
          name: 'studios',
          component: () => import('@/features/studios/StudiosPage.vue'),
          meta: { title: 'nav.studios' },
        },
        {
          path: 'clients',
          name: 'clients',
          component: () => import('@/features/clients/ClientsPage.vue'),
          meta: { title: 'nav.clients' },
        },
        {
          path: 'clients/:id',
          name: 'client-detail',
          component: () => import('@/features/clients/ClientDetailPage.vue'),
          props: true,
          meta: { title: 'nav.clients', nav: 'clients' },
        },
        {
          path: 'commissions',
          name: 'commissions',
          component: () => import('@/features/commissions/CommissionsPage.vue'),
          meta: { title: 'nav.commissions' },
        },
        {
          path: 'commissions/:id',
          name: 'commission-detail',
          component: () => import('@/features/commissions/CommissionDetailPage.vue'),
          props: true,
          meta: { title: 'nav.commissions', nav: 'commissions' },
        },
        {
          path: 'work-queue',
          name: 'work-queue',
          component: () => import('@/features/work-queue/WorkQueuePage.vue'),
          meta: { title: 'nav.workQueue' },
        },
        {
          path: 'finance',
          name: 'finance',
          component: () => import('@/features/finance/FinancePage.vue'),
          meta: { title: 'nav.finance', permission: 'finance' },
        },
        {
          path: 'portfolio',
          name: 'portfolio',
          component: () => import('@/features/portfolio/PortfolioPage.vue'),
          meta: { title: 'nav.portfolio' },
        },
        {
          path: 'files',
          name: 'files',
          component: () => import('@/features/files/FilesPage.vue'),
          meta: { title: 'nav.files' },
        },
        {
          path: 'settings/plan',
          name: 'plan',
          component: () => import('@/features/billing/PlanPage.vue'),
          meta: { title: 'billing.title', nav: 'settings' },
        },
        {
          path: 'settings/team',
          name: 'team',
          component: () => import('@/features/team/TeamPage.vue'),
          meta: { title: 'team.title', nav: 'settings' },
        },
        {
          path: 'settings/account',
          name: 'account',
          component: () => import('@/features/account/AccountPage.vue'),
          meta: { title: 'account.title', nav: 'settings' },
        },
        {
          path: 'settings/privacy',
          name: 'privacy',
          component: () => import('@/features/account/PrivacyPage.vue'),
          meta: { title: 'privacy.title', nav: 'settings' },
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
        {
          path: 'forgot-password',
          name: 'forgot-password',
          component: () => import('@/features/auth/ForgotPasswordPage.vue'),
          meta: { title: 'auth.forgot.title' },
        },
      ],
    },
    // Link do e-mail de nova senha: abre logado ou não (ADR 0018)
    {
      path: '/reset-password',
      component: () => import('@/layouts/AuthLayout.vue'),
      meta: { optionalAuth: true },
      children: [
        {
          path: '',
          name: 'reset-password',
          component: () => import('@/features/auth/ResetPasswordPage.vue'),
          meta: { title: 'auth.reset.title' },
        },
      ],
    },
    // Portal do cliente: público, o token do link é a credencial
    {
      path: '/portal/:token([A-Za-z0-9]{48})',
      name: 'portal',
      component: () => import('@/features/portal/PortalPage.vue'),
      props: true,
      meta: { title: 'portal.view.title' },
    },
    // Convite para a equipe: mostra de qual estúdio é; aceitar pede login
    {
      path: '/invite/:token([A-Za-z0-9]{48})',
      name: 'invite',
      component: () => import('@/features/team/InvitationPage.vue'),
      props: true,
      meta: { title: 'team.invite.pageTitle', optionalAuth: true },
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
  const needsSession = to.matched.some(
    (r) => r.meta.requiresAuth || r.meta.guestOnly || r.meta.optionalAuth,
  )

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

  // Link de e-mail com ?ws=: abre no estúdio certo, se a pessoa faz parte dele
  if (session.isAuthenticated && typeof to.query.ws === 'string') {
    const ws = to.query.ws
    if (ws !== session.currentWorkspace?.id && session.workspaces.some((w) => w.id === ws)) {
      session.selectWorkspace(ws)
    }
    return { ...to, query: { ...to.query, ws: undefined } }
  }

  if (to.matched.some((r) => r.meta.guestOnly) && session.isAuthenticated) {
    return safeRedirect(to.query.redirect)
  }

  return true
}

router.beforeEach(authGuard)

router.afterEach((to) => {
  const key = to.meta.title
  document.title = key ? `${i18n.global.t(key)} · Artzen` : 'Artzen'
})
