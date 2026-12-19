<script setup lang="ts">
import { watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterView, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Toaster } from '@/components/ui/sonner'
import { usePreferencesStore } from '@/stores/preferences'
import { useSessionStore } from '@/stores/session'

const { t } = useI18n()
const preferences = usePreferencesStore()
const session = useSessionStore()
const route = useRoute()
const router = useRouter()

// Sessão encerrada pelo servidor enquanto o usuário estava numa área protegida
watch(
  () => session.status,
  (status, previous) => {
    if (previous === 'authenticated' && status === 'guest') {
      if (route.matched.some((r) => r.meta.requiresAuth)) {
        if (!session.loggingOut) toast.info(t('auth.sessionExpired'))
        router.replace({ name: 'login' })
      }
    }
  },
  // Síncrono: precisa ler loggingOut no mesmo instante da mudança
  { flush: 'sync' },
)
</script>

<template>
  <RouterView />
  <Toaster :theme="preferences.theme" position="bottom-right" rich-colors close-button />
</template>
