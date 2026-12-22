<script setup lang="ts">
import { Check, ChevronsUpDown, Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import {
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  useSidebar,
} from '@/components/ui/sidebar'
import { useSessionStore } from '@/stores/session'
import CreateWorkspaceDialog from './CreateWorkspaceDialog.vue'

const { t } = useI18n()
const session = useSessionStore()
const { isMobile } = useSidebar()

const current = computed(() => session.currentWorkspace)
const initial = computed(() => current.value?.name.charAt(0).toUpperCase() ?? '?')
const creating = ref(false)
</script>

<template>
  <SidebarMenu>
    <SidebarMenuItem>
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <SidebarMenuButton
            size="lg"
            class="data-[state=open]:bg-sidebar-accent"
            data-testid="workspace-switcher"
          >
            <span
              class="flex aspect-square size-8 items-center justify-center rounded-md bg-brand text-sm font-semibold text-white"
            >
              {{ initial }}
            </span>
            <span class="grid flex-1 text-left text-sm leading-tight">
              <span class="truncate font-medium" data-testid="workspace-name">{{
                current?.name
              }}</span>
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
          <DropdownMenuSeparator />
          <DropdownMenuItem data-testid="workspace-create" @select="creating = true">
            <Plus aria-hidden="true" />
            {{ t('workspaceCreate.action') }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <CreateWorkspaceDialog v-model:open="creating" />
    </SidebarMenuItem>
  </SidebarMenu>
</template>
