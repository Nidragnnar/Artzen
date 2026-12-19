<script setup lang="ts">
import { LayoutDashboard, Settings } from '@lucide/vue'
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
import NavUser from './NavUser.vue'
import WorkspaceSwitcher from './WorkspaceSwitcher.vue'

const { t } = useI18n()
const route = useRoute()
const { isMobile, setOpenMobile } = useSidebar()

// Só módulos já implementados aparecem; os demais entram em cada fase
const items = [
  { name: 'overview', label: 'nav.overview', icon: LayoutDashboard },
  { name: 'settings', label: 'nav.settings', icon: Settings },
] as const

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
            <SidebarMenuItem v-for="item in items" :key="item.name">
              <SidebarMenuButton
                as-child
                :is-active="route.name === item.name"
                :tooltip="t(item.label)"
              >
                <RouterLink
                  :to="{ name: item.name }"
                  :aria-current="route.name === item.name ? 'page' : undefined"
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
