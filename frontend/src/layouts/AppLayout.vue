<script setup lang="ts">
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterView, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { usePermissions } from '@/composables/usePermissions'
import { useSessionStore } from '@/stores/session'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import VerifyEmailBanner from '@/components/layout/VerifyEmailBanner.vue'
import { Separator } from '@/components/ui/separator'
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const { can } = usePermissions()
const pageTitle = computed(() => (route.meta.title ? t(route.meta.title) : ''))

// Saiu da equipe (ou foi removido): o app já trocou de workspace; avisa e volta ao início
watch(
  () => session.workspaceLost,
  (lost) => {
    if (!lost) return
    session.workspaceLost = false
    toast.warning(t('team.lost', { name: session.currentWorkspace?.name ?? '' }), {
      duration: 8000,
    })
    void router.replace({ name: 'overview' })
  },
)

// Página que pede uma permissão que a pessoa não tem (ou perdeu agora): volta ao início
watch(
  () => [route.meta.permission, session.currentWorkspace?.permissions] as const,
  ([permission]) => {
    if (permission && session.currentWorkspace && !can(permission)) {
      void router.replace({ name: 'overview' })
    }
  },
  { immediate: true },
)
</script>

<template>
  <SidebarProvider>
    <AppSidebar />
    <!-- min-w-0: conteúdo largo (quadro Kanban) rola por dentro, sem alargar a página -->
    <SidebarInset class="min-w-0">
      <header class="flex h-14 shrink-0 items-center gap-2 border-b border-border px-4">
        <SidebarTrigger class="-ml-1" :aria-label="t('nav.toggleSidebar')" />
        <Separator orientation="vertical" class="mr-2 data-[orientation=vertical]:h-4" />
        <h1 class="text-sm font-medium">{{ pageTitle }}</h1>
      </header>
      <VerifyEmailBanner />
      <div class="min-w-0 flex-1 p-4 md:p-6">
        <!-- Trocar de workspace monta a página de novo (diálogos e estados do outro não ficam) -->
        <RouterView :key="session.currentWorkspace?.id" />
      </div>
    </SidebarInset>
  </SidebarProvider>
</template>
