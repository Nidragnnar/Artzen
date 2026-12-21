<script setup lang="ts">
import { Crown, LogOut, MoreHorizontal, ShieldCheck, Trash2, UserPlus, X } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Skeleton } from '@/components/ui/skeleton'
import PlanUpsell from '@/features/billing/PlanUpsell.vue'
import { useSessionStore } from '@/stores/session'
import type { TeamInvitation, TeamMember } from '@/types/api'
import { formatDate } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import {
  useLeaveMutation,
  useRemoveMemberMutation,
  useRevokeInvitationMutation,
  useTeamQuery,
} from './api'
import InviteDialog from './InviteDialog.vue'
import MemberAccessDialog from './MemberAccessDialog.vue'
import TransferOwnerDialog from './TransferOwnerDialog.vue'

const { t } = useI18n()
const session = useSessionStore()
const team = useTeamQuery()
const revoke = useRevokeInvitationMutation()
const removeMember = useRemoveMemberMutation()
const leave = useLeaveMutation()

const tz = computed(() => session.currentWorkspace?.timezone)
const data = computed(() => team.data.value)
const isOwner = computed(() => data.value?.my_role === 'owner')
const used = computed(() =>
  data.value ? data.value.members.length + data.value.invitations.length : 0,
)
const full = computed(() => data.value?.limit != null && used.value >= data.value.limit)

const inviteOpen = ref(false)
const accessOpen = ref(false)
const accessMember = ref<TeamMember | null>(null)
const removing = ref<TeamMember | null>(null)
const leaveOpen = ref(false)
const transferOpen = ref(false)
const transferTo = ref<TeamMember | null>(null)

function openTransfer(m: TeamMember) {
  transferTo.value = m
  transferOpen.value = true
}

// Administrador cuida só de integrantes; administradores são com o dono
function canChange(m: TeamMember) {
  if (!data.value?.can_manage || m.is_me || m.role === 'owner') return false
  return m.role === 'member' || isOwner.value
}

function editAccess(m: TeamMember) {
  accessMember.value = m
  accessOpen.value = true
}

async function onRevoke(i: TeamInvitation) {
  try {
    await revoke.mutateAsync(i.id)
    toast.success(t('team.revoked', { email: i.email }))
  } catch (e) {
    notifyError(e)
  }
}

async function onRemove() {
  if (!removing.value) return
  try {
    await removeMember.mutateAsync(removing.value.id)
    toast.success(t('team.removed', { name: removing.value.name }))
    removing.value = null
  } catch (e) {
    notifyError(e)
  }
}

async function onLeave() {
  const name = session.currentWorkspace?.name ?? ''
  try {
    await leave.mutateAsync()
    leaveOpen.value = false
    toast.success(t('team.left', { name }))
  } catch (e) {
    notifyError(e)
  }
}

function permissionsText(m: { role: string; permissions: string[] }) {
  if (m.role !== 'member') return t('team.permissions.all')
  if (!m.permissions.length) return t('team.permissions.none')
  return m.permissions.map((p) => t(`team.permissions.${p}`)).join(' · ')
}
</script>

<template>
  <div class="mx-auto grid max-w-4xl gap-6">
    <PageHeader class="mb-0" :title="t('team.title')" :description="t('team.subtitle')">
      <Button
        v-if="data?.can_manage && data.feature"
        data-testid="invite-open"
        :disabled="full"
        @click="inviteOpen = true"
      >
        <UserPlus />
        {{ t('team.invite.open') }}
      </Button>
    </PageHeader>

    <QueryError v-if="team.isError.value" @retry="team.refetch()" />
    <Skeleton v-else-if="team.isPending.value" class="h-48 w-full" />

    <template v-else-if="data">
      <PlanUpsell v-if="!data.feature && data.can_manage" feature="team" />
      <p v-if="full && data.feature && data.can_manage" class="text-sm text-muted-foreground">
        {{ t('team.full', { limit: data.limit }) }}
      </p>

      <Card>
        <CardHeader>
          <CardTitle>{{ t('team.members') }}</CardTitle>
          <CardDescription>
            {{ data.limit ? t('team.seats', { used, limit: data.limit }) : '' }}
          </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-1 px-2 sm:px-6">
          <div
            v-for="m in data.members"
            :key="m.id"
            class="flex min-w-0 items-center gap-3 rounded-md px-2 py-2.5"
            :data-member="m.email"
          >
            <div
              class="flex size-9 shrink-0 items-center justify-center rounded-full bg-secondary text-sm font-medium"
              aria-hidden="true"
            >
              {{ m.name.slice(0, 1).toUpperCase() }}
            </div>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium">
                {{ m.name }}
                <span v-if="m.is_me" class="font-normal text-muted-foreground">
                  ({{ t('team.you') }})
                </span>
              </p>
              <p class="truncate text-xs text-muted-foreground">{{ m.email }}</p>
              <p class="truncate text-xs text-muted-foreground" data-testid="member-permissions">
                {{ permissionsText(m) }}
              </p>
            </div>
            <Badge
              :variant="m.role === 'member' ? 'secondary' : 'default'"
              data-testid="member-role"
            >
              {{ t(`team.role.${m.role}`) }}
            </Badge>
            <DropdownMenu v-if="canChange(m)">
              <DropdownMenuTrigger as-child>
                <Button
                  variant="ghost"
                  size="icon"
                  :aria-label="t('team.actions', { name: m.name })"
                >
                  <MoreHorizontal />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem @select="editAccess(m)">
                  <ShieldCheck />
                  {{ t('team.access.open') }}
                </DropdownMenuItem>
                <DropdownMenuItem
                  v-if="isOwner"
                  data-testid="transfer-open"
                  @select="openTransfer(m)"
                >
                  <Crown />
                  {{ t('team.transfer.open') }}
                </DropdownMenuItem>
                <DropdownMenuItem class="text-destructive" @select="removing = m">
                  <Trash2 />
                  {{ t('team.remove') }}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
            <div v-else class="size-9 shrink-0" aria-hidden="true" />
          </div>
        </CardContent>
      </Card>

      <Card v-if="data.can_manage && data.invitations.length" data-testid="pending-invitations">
        <CardHeader>
          <CardTitle>{{ t('team.pending') }}</CardTitle>
          <CardDescription>{{ t('team.pendingHint') }}</CardDescription>
        </CardHeader>
        <CardContent class="grid gap-1 px-2 sm:px-6">
          <div
            v-for="i in data.invitations"
            :key="i.id"
            class="flex min-w-0 items-center gap-3 rounded-md px-2 py-2"
            :data-invitation="i.email"
          >
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium">{{ i.email }}</p>
              <p class="truncate text-xs text-muted-foreground">
                {{ t(`team.role.${i.role}`) }} ·
                {{ t('team.expires', { date: formatDate(i.expires_at, tz) }) }}
              </p>
            </div>
            <Button
              variant="ghost"
              size="sm"
              :disabled="revoke.isPending.value || (i.role === 'admin' && !isOwner)"
              @click="onRevoke(i)"
            >
              <X />
              {{ t('team.revoke') }}
            </Button>
          </div>
        </CardContent>
      </Card>

      <p
        v-if="data.my_role === 'owner' && data.members.length > 1"
        class="text-sm text-muted-foreground"
        data-testid="owner-leave-hint"
      >
        {{ t('team.ownerLeaveHint') }}
      </p>

      <!-- Quem não é dono pode sair da equipe -->
      <Card v-if="data.my_role !== 'owner'">
        <CardHeader>
          <CardTitle>{{ t('team.leaveTitle') }}</CardTitle>
          <CardDescription>{{ t('team.leaveText') }}</CardDescription>
        </CardHeader>
        <CardContent>
          <Button
            variant="outline"
            class="text-destructive"
            data-testid="leave"
            @click="leaveOpen = true"
          >
            <LogOut />
            {{ t('team.leave') }}
          </Button>
        </CardContent>
      </Card>
    </template>

    <InviteDialog v-model:open="inviteOpen" :can-invite-admin="isOwner" />
    <MemberAccessDialog v-model:open="accessOpen" :member="accessMember" :can-set-admin="isOwner" />
    <TransferOwnerDialog
      v-model:open="transferOpen"
      :member="transferTo"
      :workspace="session.currentWorkspace?.name ?? ''"
    />
    <ConfirmDialog
      :open="!!removing"
      :title="t('team.removeTitle', { name: removing?.name ?? '' })"
      :description="t('team.removeText')"
      :confirm-label="t('team.remove')"
      :loading="removeMember.isPending.value"
      @update:open="(o) => !o && (removing = null)"
      @confirm="onRemove"
    />
    <ConfirmDialog
      v-model:open="leaveOpen"
      :title="t('team.leaveConfirm', { name: session.currentWorkspace?.name ?? '' })"
      :description="t('team.leaveText')"
      :confirm-label="t('team.leave')"
      :loading="leave.isPending.value"
      @confirm="onLeave"
    />
  </div>
</template>
