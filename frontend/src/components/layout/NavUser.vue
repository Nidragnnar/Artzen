<script setup lang="ts">
import {
  ChevronsUpDown,
  CircleHelp,
  Gem,
  LogOut,
  Moon,
  Settings,
  Sun,
  UsersRound,
} from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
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
import { usePreferencesStore } from '@/stores/preferences'
import { useSessionStore } from '@/stores/session'

const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const preferences = usePreferencesStore()
const { isMobile } = useSidebar()

const initials = computed(() =>
  (session.user?.name ?? '?')
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join(''),
)

async function logout() {
  try {
    await session.logout()
    toast.success(t('auth.logout.done'))
  } finally {
    await router.replace({ name: 'login' })
  }
}
</script>

<template>
  <SidebarMenu>
    <SidebarMenuItem>
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <SidebarMenuButton
            size="lg"
            class="data-[state=open]:bg-sidebar-accent"
            data-testid="user-menu"
          >
            <Avatar class="size-8 rounded-md">
              <AvatarFallback class="rounded-md">{{ initials }}</AvatarFallback>
            </Avatar>
            <span class="grid flex-1 text-left text-sm leading-tight">
              <span class="truncate font-medium">{{ session.user?.name }}</span>
              <span class="truncate text-xs text-muted-foreground">{{ session.user?.email }}</span>
            </span>
            <ChevronsUpDown class="ml-auto" />
          </SidebarMenuButton>
        </DropdownMenuTrigger>

        <DropdownMenuContent
          class="min-w-56"
          :side="isMobile ? 'bottom' : 'right'"
          align="end"
          :side-offset="4"
        >
          <DropdownMenuLabel class="font-normal">
            <span class="block truncate font-medium">{{ session.user?.name }}</span>
            <span class="block truncate text-xs text-muted-foreground">
              {{ t('layout.plan', { plan: session.currentWorkspace?.plan.name }) }}
            </span>
          </DropdownMenuLabel>
          <DropdownMenuSeparator />
          <DropdownMenuGroup>
            <DropdownMenuItem data-testid="nav-plan" @select="router.push({ name: 'plan' })">
              <Gem />
              {{ t('nav.plan') }}
            </DropdownMenuItem>
            <DropdownMenuItem data-testid="nav-team" @select="router.push({ name: 'team' })">
              <UsersRound />
              {{ t('nav.team') }}
            </DropdownMenuItem>
            <DropdownMenuItem @select="router.push({ name: 'settings' })">
              <Settings />
              {{ t('nav.settings') }}
            </DropdownMenuItem>
            <DropdownMenuItem @select.prevent="preferences.toggleTheme()">
              <Sun v-if="preferences.theme === 'dark'" />
              <Moon v-else />
              {{ preferences.theme === 'dark' ? t('layout.themeLight') : t('layout.themeDark') }}
            </DropdownMenuItem>
          </DropdownMenuGroup>
          <DropdownMenuSeparator />
          <!-- Guia público, servido pelo backend -->
          <DropdownMenuItem as-child>
            <a href="/ajuda" target="_blank" rel="noopener">
              <CircleHelp />
              {{ t('nav.help') }}
            </a>
          </DropdownMenuItem>
          <DropdownMenuItem data-testid="logout" @select="logout">
            <LogOut />
            {{ t('auth.logout.action') }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </SidebarMenuItem>
  </SidebarMenu>
</template>
