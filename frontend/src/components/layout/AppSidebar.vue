<script setup lang="ts">
import {
  Building2,
  ClipboardList,
  FolderOpen,
  Images,
  KanbanSquare,
  LayoutDashboard,
  Settings,
  Users,
  Wallet,
} from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute } from 'vue-router'
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarGroup,
  SidebarGroupContent,
  SidebarGroupLabel,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarRail,
  useSidebar,
} from '@/components/ui/sidebar'
import { usePermissions } from '@/composables/usePermissions'
import { useSessionStore } from '@/stores/session'
import NavUser from './NavUser.vue'
import WorkspaceSwitcher from './WorkspaceSwitcher.vue'

const { t } = useI18n()
const route = useRoute()
const { isMobile, setOpenMobile } = useSidebar()

// Só módulos já implementados aparecem; os demais entram em cada fase
const items = [
  { name: 'overview', label: 'nav.overview', icon: LayoutDashboard },
  { name: 'studios', label: 'nav.studios', icon: Building2 },
  { name: 'clients', label: 'nav.clients', icon: Users },
  { name: 'commissions', label: 'nav.commissions', icon: ClipboardList },
  { name: 'work-queue', label: 'nav.workQueue', icon: KanbanSquare },
  { name: 'finance', label: 'nav.finance', icon: Wallet },
  { name: 'portfolio', label: 'nav.portfolio', icon: Images },
  { name: 'files', label: 'nav.files', icon: FolderOpen },
  { name: 'settings', label: 'nav.settings', icon: Settings },
] as const

const { can } = usePermissions()
const session = useSessionStore()
// Financeiro some para quem não tem a permissão; "Todos os estúdios" só com mais de um
const visibleItems = computed(() =>
  items.filter(
    (i) =>
      (i.name !== 'finance' || can('finance')) &&
      (i.name !== 'studios' || session.workspaces.length > 1),
  ),
)

const isActive = (name: string) => (route.meta.nav ?? route.name) === name

function onNavigate() {
  if (isMobile.value) setOpenMobile(false)
}
</script>

<template>
  <Sidebar collapsible="icon">
    <SidebarHeader>
      <WorkspaceSwitcher />
    </SidebarHeader>

    <SidebarContent>
      <SidebarGroup>
        <SidebarGroupLabel>{{ t('nav.main') }}</SidebarGroupLabel>
        <SidebarGroupContent>
          <SidebarMenu>
            <SidebarMenuItem v-for="item in visibleItems" :key="item.name">
              <SidebarMenuButton as-child :is-active="isActive(item.name)" :tooltip="t(item.label)">
                <RouterLink
                  :to="{ name: item.name }"
                  :aria-current="isActive(item.name) ? 'page' : undefined"
                  @click="onNavigate"
                >
                  <component :is="item.icon" />
                  <span>{{ t(item.label) }}</span>
                </RouterLink>
              </SidebarMenuButton>
            </SidebarMenuItem>
          </SidebarMenu>
        </SidebarGroupContent>
      </SidebarGroup>
    </SidebarContent>

    <SidebarFooter>
      <NavUser />
    </SidebarFooter>
    <SidebarRail />
  </Sidebar>
</template>
