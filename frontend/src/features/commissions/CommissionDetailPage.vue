<script setup lang="ts">
import {
  Archive,
  ArchiveRestore,
  ArrowLeft,
  ChevronDown,
  Copy,
  ExternalLink,
  MoreHorizontal,
  Pencil,
  Plus,
  Trash2,
} from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import PriorityBadge from '@/components/shared/PriorityBadge.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Progress } from '@/components/ui/progress'
import { Skeleton } from '@/components/ui/skeleton'
import ActivityList from '@/features/activity/ActivityList.vue'
import { useTasksQuery } from '@/features/work-queue/api'
import TaskDialog from '@/features/work-queue/TaskDialog.vue'
import { ApiError } from '@/services/http'
import { usePermissions } from '@/composables/usePermissions'
import { useSessionStore } from '@/stores/session'
import type { CommissionStatus } from '@/types/api'
import { formatDate, formatDay, formatMoney } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import {
  useArchiveCommissionMutation,
  useChangeStatusMutation,
  useCommissionActivityQuery,
  useCommissionQuery,
  useDeleteCommissionMutation,
  useDuplicateCommissionMutation,
} from './api'
import CommissionFormDialog from './CommissionFormDialog.vue'
import CommissionUpdates from './CommissionUpdates.vue'
import CommissionPayments from '@/features/finance/CommissionPayments.vue'
import LinkedFiles from '@/features/files/LinkedFiles.vue'
import ShareLinksCard from '@/features/portal/ShareLinksCard.vue'
import StatusBadge from './StatusBadge.vue'
import { useAssigneeOptions } from '@/features/team/api'

const props = defineProps<{ id: string }>()
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const timeZone = computed(() => session.currentWorkspace?.timezone)

const { data: commission, isPending, isError, error, refetch } = useCommissionQuery(() => props.id)
const tasks = useTasksQuery(() => ({ commission_id: props.id }))
const activity = useCommissionActivityQuery(() => props.id)
const notFound = computed(() => error.value instanceof ApiError && error.value.status === 404)

const changeStatus = useChangeStatusMutation()
const duplicate = useDuplicateCommissionMutation()
const archive = useArchiveCommissionMutation()
const remove = useDeleteCommissionMutation()

const editOpen = ref(false)
const deleteOpen = ref(false)
const { canFinance, canDelete } = usePermissions()
const taskOpen = ref(false)

async function onChangeStatus(status: CommissionStatus) {
  try {
    await changeStatus.mutateAsync({ id: props.id, status })
    toast.success(t('commissions.statusChanged', { status: t(`commissionStatus.${status}`) }))
  } catch (e) {
    notifyError(e)
  }
}

async function onDuplicate() {
  try {
    const copy = await duplicate.mutateAsync(props.id)
    toast.success(t('commissions.duplicated'))
    router.push({ name: 'commission-detail', params: { id: copy.id } })
  } catch (e) {
    notifyError(e)
  }
}

async function onArchive(archived: boolean) {
  try {
    await archive.mutateAsync({ id: props.id, archived })
    toast.success(archived ? t('commissions.archivedDone') : t('commissions.unarchivedDone'))
  } catch (e) {
    notifyError(e)
  }
}

async function onDelete() {
  try {
    await remove.mutateAsync(props.id)
    toast.success(t('commissions.deleted'))
    deleteOpen.value = false
    router.push({ name: 'commissions' })
  } catch (e) {
    deleteOpen.value = false
    notifyError(e)
  }
}

const assignees = useAssigneeOptions()

const details = computed(() => {
  const c = commission.value
  if (!c) return []
  return [
    { label: t('commissions.fields.price'), value: formatMoney(c.price.amount, c.price.currency) },
    {
      label: t('commissions.fields.dueDate'),
      value: c.due_date ? formatDay(c.due_date) : t('commissions.noDueDate'),
      danger: c.is_overdue,
    },
    { label: t('commissions.fields.category'), value: c.category ?? '—' },
    // Só em estúdio com equipe (ou quando já tem alguém marcado)
    ...(assignees.enabled.value || c.assignee
      ? [{ label: t('assignee.label'), value: c.assignee?.name ?? t('assignee.nobody') }]
      : []),
    { label: t('commissions.fields.createdAt'), value: formatDate(c.created_at, timeZone.value) },
  ]
})
</script>

<template>
  <div>
    <RouterLink
      :to="{ name: 'commissions' }"
      class="mb-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
    >
      <ArrowLeft class="size-4" />
      {{ t('commissions.title') }}
    </RouterLink>

    <QueryError
      v-if="isError"
      :message="notFound ? t('commissions.notFound') : undefined"
      @retry="refetch()"
    />

    <div v-else-if="isPending" class="grid gap-4" aria-busy="true">
      <Skeleton class="h-8 w-72" />
      <Skeleton class="h-48 w-full" />
    </div>

    <template v-else-if="commission">
      <PageHeader :title="commission.title">
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button :disabled="changeStatus.isPending.value" data-testid="change-status">
              {{ t('commissions.changeStatus') }}
              <ChevronDown />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="min-w-52">
            <DropdownMenuLabel class="text-xs text-muted-foreground">
              <!-- Entregue ou cancelada: as opções reabrem a comissão -->
              {{
                commission.status === 'delivered' || commission.status === 'cancelled'
                  ? t('commissions.reopenAs')
                  : `${t(`commissionStatus.${commission.status}`)} →`
              }}
            </DropdownMenuLabel>
            <DropdownMenuItem
              v-for="s in commission.allowed_transitions"
              :key="s"
              @select="onChangeStatus(s)"
            >
              <StatusBadge :status="s" />
            </DropdownMenuItem>
            <DropdownMenuItem v-if="!commission.allowed_transitions.length" disabled>
              {{ t('commissions.noTransitions') }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <Button variant="outline" @click="editOpen = true">
          <Pencil />
          {{ t('common.edit') }}
        </Button>

        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button variant="outline" size="icon" :aria-label="t('common.actions')">
              <MoreHorizontal />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem @select="onDuplicate">
              <Copy />
              {{ t('commissions.duplicate') }}
            </DropdownMenuItem>
            <DropdownMenuItem v-if="commission.archived_at" @select="onArchive(false)">
              <ArchiveRestore />
              {{ t('commissions.unarchive') }}
            </DropdownMenuItem>
            <DropdownMenuItem
              v-else
              :disabled="!commission.can_archive"
              :title="commission.can_archive ? undefined : t('commissions.archiveHint')"
              @select="onArchive(true)"
            >
              <Archive />
              {{ t('commissions.archive') }}
            </DropdownMenuItem>
            <DropdownMenuSeparator v-if="canDelete" />
            <DropdownMenuItem v-if="canDelete" class="text-destructive" @select="deleteOpen = true">
              <Trash2 />
              {{ t('common.delete') }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </PageHeader>

      <div class="mb-6 -mt-3 flex flex-wrap items-center gap-2 text-sm">
        <StatusBadge :status="commission.status" data-testid="commission-status" />
        <PriorityBadge :priority="commission.priority" />
        <Badge v-if="commission.archived_at" variant="outline">{{
          t('commissions.archived')
        }}</Badge>
        <Badge v-if="commission.is_overdue" variant="destructive">{{
          t('commissions.overdue')
        }}</Badge>
        <span class="text-muted-foreground">·</span>
        <RouterLink
          v-if="commission.client && !commission.client.is_deleted"
          :to="{ name: 'client-detail', params: { id: commission.client.id } }"
          class="text-primary-text hover:underline"
        >
          {{ commission.client.name }}
        </RouterLink>
        <span v-else class="text-muted-foreground">{{ commission.client?.name }}</span>
      </div>

      <div class="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-3">
        <div class="grid min-w-0 content-start gap-4 lg:col-span-2">
          <Card>
            <CardHeader>
              <CardTitle>{{ t('commissions.details') }}</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-4">
              <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div v-for="d in details" :key="d.label" class="grid gap-0.5">
                  <dt class="text-muted-foreground">{{ d.label }}</dt>
                  <dd class="font-medium" :class="{ 'text-destructive': d.danger }">
                    {{ d.value }}
                  </dd>
                </div>
              </dl>
              <div v-if="commission.progress_percent != null" class="grid gap-1.5">
                <div class="flex justify-between text-sm">
                  <span class="text-muted-foreground">{{ t('commissions.progress') }}</span>
                  <span class="font-medium">{{ commission.progress_percent }}%</span>
                </div>
                <Progress :model-value="commission.progress_percent" />
              </div>
              <div>
                <p class="mb-1 text-sm text-muted-foreground">
                  {{ t('commissions.fields.description') }}
                </p>
                <p class="text-sm whitespace-pre-line">
                  {{ commission.description || t('commissions.descriptionEmpty') }}
                </p>
              </div>
              <div>
                <p class="mb-1 text-sm text-muted-foreground">
                  {{ t('commissions.fields.references') }}
                </p>
                <ul v-if="commission.references.length" class="grid gap-1">
                  <li v-for="r in commission.references" :key="r.url">
                    <a
                      :href="r.url"
                      target="_blank"
                      rel="noopener noreferrer nofollow"
                      class="inline-flex max-w-full items-center gap-1 text-sm text-primary-text hover:underline"
                    >
                      <ExternalLink class="size-3.5 shrink-0" />
                      <span class="truncate">{{ r.label || r.url }}</span>
                    </a>
                  </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                  {{ t('commissions.referencesEmpty') }}
                </p>
              </div>
              <div v-if="commission.delivery_info">
                <p class="mb-1 text-sm text-muted-foreground">
                  {{ t('commissions.fields.deliveryInfo') }}
                </p>
                <p class="text-sm whitespace-pre-line">{{ commission.delivery_info }}</p>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>{{ t('commissions.updates.title') }}</CardTitle>
            </CardHeader>
            <CardContent>
              <CommissionUpdates :commission-id="commission.id" :time-zone="timeZone" />
            </CardContent>
          </Card>
        </div>

        <div class="grid min-w-0 content-start gap-4">
          <CommissionPayments v-if="canFinance" :commission="commission" />
          <LinkedFiles :commission-id="commission.id" upload />
          <ShareLinksCard :commission-id="commission.id" :time-zone="timeZone" />
          <Card>
            <CardHeader class="flex flex-row items-center justify-between gap-2">
              <CardTitle>{{ t('commissions.tasks') }}</CardTitle>
              <Button size="sm" variant="outline" @click="taskOpen = true">
                <Plus />
                {{ t('commissions.addTask') }}
              </Button>
            </CardHeader>
            <CardContent class="grid gap-3">
              <p v-if="commission.tasks_count" class="text-sm text-muted-foreground">
                {{
                  t('commissions.tasksCount', {
                    done: commission.tasks_done_count,
                    total: commission.tasks_count,
                  })
                }}
              </p>
              <p v-if="!tasks.data.value?.length" class="text-sm text-muted-foreground">
                {{ t('commissions.noTasks') }}
              </p>
              <ul v-else class="grid gap-1.5">
                <li
                  v-for="task in tasks.data.value"
                  :key="task.id"
                  class="flex items-center justify-between gap-2 text-sm"
                >
                  <span
                    class="truncate"
                    :class="{ 'line-through text-muted-foreground': task.column === 'done' }"
                  >
                    {{ task.title }}
                  </span>
                  <Badge variant="outline">{{ t(`columns.${task.column}`) }}</Badge>
                </li>
              </ul>
              <RouterLink
                :to="{ name: 'work-queue', query: { commission: commission.id } }"
                class="text-sm text-primary-text hover:underline"
              >
                {{ t('commissions.openQueue') }}
              </RouterLink>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>{{ t('commissions.fields.internalNotes') }}</CardTitle>
            </CardHeader>
            <CardContent>
              <p
                class="text-sm whitespace-pre-line"
                :class="{ 'text-muted-foreground': !commission.internal_notes }"
              >
                {{ commission.internal_notes || t('commissions.notesEmpty') }}
              </p>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>{{ t('clients.activity') }}</CardTitle>
            </CardHeader>
            <CardContent>
              <ActivityList
                :items="activity.data.value"
                :loading="activity.isPending.value"
                :time-zone="timeZone"
              />
            </CardContent>
          </Card>
        </div>
      </div>

      <CommissionFormDialog v-model:open="editOpen" :commission="commission" />
      <TaskDialog v-model:open="taskOpen" :default-commission-id="commission.id" />
      <ConfirmDialog
        v-model:open="deleteOpen"
        :title="t('commissions.deleteTitle', { title: commission.title })"
        :description="t('commissions.deleteText')"
        :loading="remove.isPending.value"
        @confirm="onDelete"
      />
    </template>
  </div>
</template>
