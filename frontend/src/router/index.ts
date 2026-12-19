import { createRouter, createWebHistory } from 'vue-router'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'system-status',
      component: () => import('@/features/system-status/SystemStatusPage.vue'),
      meta: { title: 'Status do sistema' },
    },
  ],
})

router.afterEach((to) => {
  const title = to.meta.title as string | undefined
  document.title = title ? `${title} · ArtistHub` : 'ArtistHub'
})
