<script setup lang="ts">
import { Archive, ClipboardList, Plus, Search } from '@lucide/vue'
import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/shared/EmptyState.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import PaginationBar from '@/components/shared/PaginationBar.vue'
import PriorityBadge from '@/components/shared/PriorityBadge.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { useClientOptionsQuery } from '@/features/clients/api'
import { useAssigneeOptions } from '@/features/team/api'
import AssigneeSelect from '@/features/team/AssigneeSelect.vue'
import type { CommissionStatus, Priority } from '@/types/api'
import { formatDay, formatMoney } from '@/utils/format'
import { useCommissionsQuery, type CommissionFilters } from './api'
import CommissionFormDialog from './CommissionFormDialog.vue'
import CommissionListItem from './CommissionListItem.vue'
import { PRIORITIES, STATUSES } from './constants'
import StatusBadge from './StatusBadge.vue'

const { t } = useI18n()
const clients = useClientOptionsQuery()
const assignees = useAssigneeOptions()

const search = ref('')
const q = refDebounced(search, 300)
const status = ref<CommissionStatus | ''>('')
const clientId = ref('')
const priority = ref<Priority | ''>('')
const assignee = ref('')
const archived = ref<NonNullable<CommissionFilters['archived']>>('exclude')
const overdue = ref(false)
const sort = ref<NonNullable<CommissionFilters['sort']>>('created_at')
const page = ref(1)

watch([q, status, clientId, priority, assignee, archived, overdue, sort], () => (page.value = 1))

const filters = computed<CommissionFilters>(() => ({
  q: q.value,
  status: status.value,
  client_id: clientId.value,
  priority: priority.value,
  assignee: assignee.value,
  archived: archived.value,
  overdue: overdue.value,
  sort: sort.value,
  page: page.value,
}))
const { data, isPending, isError, refetch } = useCommissionsQuery(filters)
const hasFilters = computed(
  () =>
    !!q.value ||
    !!status.value ||
    !!clientId.value ||
    !!priority.value ||
    !!assignee.value ||
    overdue.value ||
    archived.value !== 'exclude',
)

const formOpen = ref(false)
</script>

<template>
  <div>
    <PageHeader :title="t('commissions.title')" :description="t('commissions.subtitle')">
      <Button @click="formOpen = true">
        <Plus />
        {{ t('commissions.new') }}
      </Button>
    </PageHeader>

    <div class="mb-4 grid gap-2">
      <div class="flex flex-col gap-2 sm:flex-row">
        <div class="relative flex-1">
          <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
          />
          <Input
            v-model="search"
            type="search"
            class="pl-9"
            :placeholder="t('commissions.searchPlaceholder')"
            :aria-label="t('common.search')"
          />
        </div>
        <NativeSelect v-model="sort" class="sm:w-56" :aria-label="t('common.sortBy')">
          <NativeSelectOption
            v-for="s in ['created_at', 'due_date', 'price_amount', 'title', 'status_changed_at']"
            :key="s"
            :value="s"
          >
            {{ t(`commissions.sort.${s}`) }}
          </NativeSelectOption>
        </NativeSelect>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <NativeSelect v-model="status" :aria-label="t('commissions.columns.status')">
          <NativeSelectOption value="">{{ t('commissions.allStatuses') }}</NativeSelectOption>
          <NativeSelectOption v-for="s in STATUSES" :key="s" :value="s">
            {{ t(`commissionStatus.${s}`) }}
          </NativeSelectOption>
        </NativeSelect>
        <NativeSelect v-model="clientId" :aria-label="t('commissions.fields.client')">
          <NativeSelectOption value="">{{ t('commissions.allClients') }}</NativeSelectOption>
          <NativeSelectOption v-for="c in clients.data.value" :key="c.id" :value="c.id">
            {{ c.name }}
          </NativeSelectOption>
        </NativeSelect>
        <NativeSelect v-model="priority" :aria-label="t('commissions.fields.priority')">
          <NativeSelectOption value="">{{ t('commissions.allPriorities') }}</NativeSelectOption>
          <NativeSelectOption v-for="p in PRIORITIES" :key="p" :value="p">
            {{ t(`priorities.${p}`) }}
          </NativeSelectOption>
        </NativeSelect>
        <AssigneeSelect v-if="assignees.enabled.value" v-model="assignee" filter />
        <NativeSelect v-model="archived" :aria-label="t('commissions.archived')">
          <NativeSelectOption value="exclude">
            {{ t('commissions.archivedFilter.exclude') }}
          </NativeSelectOption>
          <NativeSelectOption value="only">{{
            t('commissions.archivedFilter.only')
          }}</NativeSelectOption>
          <NativeSelectOption value="include">
            {{ t('commissions.archivedFilter.include') }}
          </NativeSelectOption>
        </NativeSelect>
        <div class="flex items-center gap-2 px-1">
          <Checkbox id="overdue-only" v-model="overdue" />
          <Label for="overdue-only" class="font-normal">{{ t('commissions.overdueOnly') }}</Label>
        </div>
      </div>
    </div>

    <QueryError v-if="isError" @retry="refetch()" />

    <Card v-else-if="isPending" class="gap-0 p-0" aria-busy="true">
      <div v-for="n in 5" :key="n" class="flex items-center gap-4 border-b border-border p-4">
        <Skeleton class="h-4 w-48" />
        <Skeleton class="h-4 w-24" />
      </div>
    </Card>

    <template v-else-if="data">
      <EmptyState
        v-if="data.data.length === 0"
        :icon="ClipboardList"
        :title="hasFilters ? t('commissions.noResults') : t('commissions.emptyTitle')"
        :description="hasFilters ? undefined : t('commissions.emptyText')"
      >
        <Button v-if="!hasFilters" @click="formOpen = true">
          <Plus />
          {{ t('commissions.new') }}
        </Button>
      </EmptyState>

      <template v-else>
        <Card class="hidden gap-0 p-0 md:block">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{{ t('commissions.columns.commission') }}</TableHead>
                <TableHead>{{ t('commissions.columns.client') }}</TableHead>
                <TableHead>{{ t('commissions.columns.status') }}</TableHead>
                <TableHead>{{ t('commissions.columns.due') }}</TableHead>
                <TableHead class="text-right">{{ t('commissions.columns.price') }}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow v-for="c in data.data" :key="c.id" data-testid="commission-row">
                <TableCell class="max-w-72">
                  <RouterLink
                    :to="{ name: 'commission-detail', params: { id: c.id } }"
                    class="flex items-center gap-2 font-medium hover:underline"
                  >
                    <span class="truncate">{{ c.title }}</span>
                    <Archive
                      v-if="c.archived_at"
                      class="size-3.5 shrink-0 text-muted-foreground"
                      :aria-label="t('commissions.archived')"
                    />
                  </RouterLink>
                  <div class="mt-1 flex items-center gap-2">
                    <span v-if="c.category" class="text-xs text-muted-foreground">
                      {{ c.category }}
                    </span>
                    <PriorityBadge :priority="c.priority" hide-normal />
                    <span
                      v-if="c.assignee"
                      class="truncate text-xs text-muted-foreground"
                      data-testid="commission-assignee"
                    >
                      · {{ c.assignee.name }}
                    </span>
                  </div>
                </TableCell>
                <TableCell class="text-muted-foreground">{{ c.client?.name }}</TableCell>
                <TableCell><StatusBadge :status="c.status" /></TableCell>
                <TableCell :class="c.is_overdue ? 'text-destructive' : 'text-muted-foreground'">
                  <template v-if="c.due_date">
                    {{ formatDay(c.due_date) }}
                    <span v-if="c.is_overdue" class="block text-xs">
                      {{ t('commissions.overdue') }}
                    </span>
                  </template>
                  <template v-else>—</template>
                </TableCell>
                <TableCell class="text-right tabular-nums">
                  {{ formatMoney(c.price.amount, c.price.currency) }}
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </Card>

        <ul class="grid gap-2 md:hidden">
          <li v-for="c in data.data" :key="c.id">
            <CommissionListItem :commission="c" />
          </li>
        </ul>

        <PaginationBar v-model="page" :meta="data.meta" />
      </template>
    </template>

    <CommissionFormDialog v-model:open="formOpen" />
  </div>
</template>
