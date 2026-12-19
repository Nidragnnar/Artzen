<script setup lang="ts">
import { Check, ChevronsUpDown } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import {
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  useSidebar,
} from '@/components/ui/sidebar'
import { useSessionStore } from '@/stores/session'

const { t } = useI18n()
const session = useSessionStore()
const { isMobile } = useSidebar()

const current = computed(() => session.currentWorkspace)
const initial = computed(() => current.value?.name.charAt(0).toUpperCase() ?? '?')
// Com um único workspace não há o que trocar: mostra só a identificação
const canSwitch = computed(() => session.workspaces.length > 1)
</script>

<template>
  <SidebarMenu>
    <SidebarMenuItem>
      <DropdownMenu v-if="canSwitch">
        <DropdownMenuTrigger as-child>
          <SidebarMenuButton size="lg" class="data-[state=open]:bg-sidebar-accent">
            <span
              class="flex aspect-square size-8 items-center justify-center rounded-md bg-brand text-sm font-semibold text-white"
            >
              {{ initial }}
            </span>
            <span class="grid flex-1 text-left text-sm leading-tight">
              <span class="truncate font-medium">{{ current?.name }}</span>
              <span class="truncate text-xs text-muted-foreground">
                {{ t('layout.plan', { plan: current?.plan.name }) }}
              </span>
            </span>
            <ChevronsUpDown class="ml-auto" />
          </SidebarMenuButton>
        </DropdownMenuTrigger>
        <DropdownMenuContent
          class="min-w-56"
          :side="isMobile ? 'bottom' : 'right'"
          align="start"
          :side-offset="4"
        >
          <DropdownMenuLabel class="text-xs text-muted-foreground">
            {{ t('layout.workspaces') }}
          </DropdownMenuLabel>
          <DropdownMenuItem
            v-for="workspace in session.workspaces"
            :key="workspace.id"
            @select="session.selectWorkspace(workspace.id)"
          >
            <span class="truncate">{{ workspace.name }}</span>
            <Check v-if="workspace.id === current?.id" class="ml-auto" />
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <div v-else class="flex items-center gap-2 p-2" data-testid="workspace-identity">
        <span
          class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-brand text-sm font-semibold text-white"
        >
          {{ initial }}
        </span>
        <span class="grid flex-1 text-sm leading-tight group-data-[collapsible=icon]:hidden">
          <span class="truncate font-medium" data-testid="workspace-name">{{ current?.name }}</span>
          <span class="truncate text-xs text-muted-foreground">
            {{ t('layout.plan', { plan: current?.plan.name }) }}
          </span>
        </span>
      </div>
    </SidebarMenuItem>
  </SidebarMenu>
</template>
