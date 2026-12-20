import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'
import 'vue-sonner/style.css'
import './style.css'
import App from './App.vue'
import { i18n } from './i18n'
import { router } from './router'
import { toast } from 'vue-sonner'
import { queryClient } from './services/query-client'
import { setPlanLimitHandler } from './services/http'
import { usePreferencesStore } from './stores/preferences'

const app = createApp(App)
app.use(createPinia())
app.use(i18n)
app.use(router)
app.use(VueQueryPlugin, { queryClient })

// Ação barrada pelo plano: explica e leva aos planos
setPlanLimitHandler((error) => {
  toast.warning(error.message, {
    id: 'plan-limit',
    duration: 8000,
    action: {
      label: i18n.global.t('billing.seePlans'),
      onClick: () => router.push({ name: 'plan' }),
    },
  })
})

// Aplica o tema salvo antes da primeira pintura
usePreferencesStore()

app.mount('#app')
