import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'
import 'vue-sonner/style.css'
import './style.css'
import App from './App.vue'
import { i18n } from './i18n'
import { router } from './router'
import { queryClient } from './services/query-client'
import { usePreferencesStore } from './stores/preferences'

const app = createApp(App)
app.use(createPinia())
app.use(i18n)
app.use(router)
app.use(VueQueryPlugin, { queryClient })

// Aplica o tema salvo antes da primeira pintura
usePreferencesStore()

app.mount('#app')
