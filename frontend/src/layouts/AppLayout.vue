<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterView, useRoute } from 'vue-router'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import { Separator } from '@/components/ui/separator'
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar'

const { t } = useI18n()
const route = useRoute()
const pageTitle = computed(() => (route.meta.title ? t(route.meta.title) : ''))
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
      <div class="min-w-0 flex-1 p-4 md:p-6">
        <RouterView />
      </div>
    </SidebarInset>
  </SidebarProvider>
</template>
