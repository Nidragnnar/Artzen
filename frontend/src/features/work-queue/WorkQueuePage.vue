<script setup lang="ts">
import { CalendarDays, KanbanSquare, List, ListTodo, Plus, Search } from '@lucide/vue'
import { refDebounced, useStorage } from '@vueuse/core'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/shared/EmptyState.vue'
import PageHeader from '@/components/shared/PageHeader.vue'
import QueryError from '@/components/shared/QueryError.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Skeleton } from '@/components/ui/skeleton'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { useCommissionsQuery } from '@/features/commissions/api'
import { PRIORITIES } from '@/features/commissions/constants'
import { useAssigneeOptions } from '@/features/team/api'
import AssigneeSelect from '@/features/team/AssigneeSelect.vue'
import { useSessionStore } from '@/stores/session'
import type { Priority, TaskColumn } from '@/types/api'
import { todayIn } from '@/utils/format'
import { MAX_TASKS, useTasksQuery, type TaskFilters } from './api'
import KanbanBoard from './KanbanBoard.vue'
import TaskCalendar from './TaskCalendar.vue'
import TaskDialog from './TaskDialog.vue'
import TaskListView from './TaskListView.vue'

type View = 'kanban' | 'list' | 'calendar'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()

// Visualização escolhida fica salva neste dispositivo
const view = useStorage<View>('artzen.workQueueView', 'kanban')
const search = ref('')
const q = refDebounced(search, 300)
const commissionId = ref(typeof route.query.commission === 'string' ? route.query.commission : '')
const priority = ref<Priority | ''>('')
const assignee = ref('')
const assignees = useAssigneeOptions()

// Filtro de comissão vai para a URL (link "Ver na Work Queue" da comissão)
watch(commissionId, (id) =>
  router.replace({ query: { ...route.query, commission: id || undefined } }),
)

const filters = computed<TaskFilters>(() => ({
  q: q.value,
  commission_id: commissionId.value,
  priority: priority.value,
  assignee: assignee.value,
}))
const { data: tasks, isPending, isError, refetch } = useTasksQuery(filters)
const commissions = useCommissionsQuery(() => ({ per_page: 100 }))
const hasFilters = computed(
  () => !!q.value || !!commissionId.value || !!priority.value || !!assignee.value,
)
const today = computed(() => todayIn(session.currentWorkspace?.timezone ?? 'America/Sao_Paulo'))

const dialogOpen = ref(false)
const dialogTaskId = ref<string | null>(null)
const dialogColumn = ref<TaskColumn>('backlog')

function openTask(id: string) {
  dialogTaskId.value = id
  dialogOpen.value = true
}

// Link do e-mail de atribuição (?task=) abre a tarefa direto
if (typeof route.query.task === 'string') {
  openTask(route.query.task)
  router.replace({ query: { ...route.query, task: undefined } })
}
function createTask(column: TaskColumn = 'backlog') {
  dialogTaskId.value = null
  dialogColumn.value = column
  dialogOpen.value = true
}
</script>

<template>
  <div>
    <PageHeader :title="t('tasks.title')" :description="t('tasks.subtitle')">
      <Button @click="createTask()">
        <Plus />
        {{ t('tasks.new') }}
      </Button>
    </PageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-2">
      <Tabs v-model="view">
        <TabsList>
          <TabsTrigger value="kanban">
            <KanbanSquare />
            {{ t('tasks.views.kanban') }}
          </TabsTrigger>
          <TabsTrigger value="list">
            <List />
            {{ t('tasks.views.list') }}
          </TabsTrigger>
          <TabsTrigger value="calendar">
            <CalendarDays />
            {{ t('tasks.views.calendar') }}
          </TabsTrigger>
        </TabsList>
      </Tabs>
      <div class="relative min-w-56 flex-1">
        <Search
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <Input
          v-model="search"
          type="search"
          class="pl-9"
          :placeholder="t('tasks.searchPlaceholder')"
          :aria-label="t('common.search')"
        />
      </div>
      <NativeSelect v-model="commissionId" class="w-56" :aria-label="t('tasks.fields.commission')">
        <NativeSelectOption value="">{{ t('tasks.allCommissions') }}</NativeSelectOption>
        <NativeSelectOption v-for="c in commissions.data.value?.data" :key="c.id" :value="c.id">
          {{ c.title }}
        </NativeSelectOption>
      </NativeSelect>
      <NativeSelect v-model="priority" class="w-48" :aria-label="t('tasks.fields.priority')">
        <NativeSelectOption value="">{{ t('commissions.allPriorities') }}</NativeSelectOption>
        <NativeSelectOption v-for="p in PRIORITIES" :key="p" :value="p">
          {{ t(`priorities.${p}`) }}
        </NativeSelectOption>
      </NativeSelect>
      <AssigneeSelect v-if="assignees.enabled.value" v-model="assignee" filter />
    </div>

    <QueryError v-if="isError" @retry="refetch()" />

    <div v-else-if="isPending" class="grid grid-cols-2 gap-3 md:grid-cols-5" aria-busy="true">
      <Skeleton v-for="n in 5" :key="n" class="h-64 w-full" />
    </div>

    <template v-else-if="tasks">
      <p v-if="tasks.length >= MAX_TASKS" class="mb-3 text-sm text-warning">
        {{ t('tasks.limitWarning', { n: MAX_TASKS }) }}
      </p>

      <EmptyState
        v-if="tasks.length === 0 && (hasFilters || view !== 'kanban')"
        :icon="ListTodo"
        :title="hasFilters ? t('tasks.noResults') : t('tasks.emptyTitle')"
        :description="hasFilters ? undefined : t('tasks.emptyText')"
      >
        <Button v-if="!hasFilters" @click="createTask()">
          <Plus />
          {{ t('tasks.new') }}
        </Button>
      </EmptyState>

      <KanbanBoard
        v-else-if="view === 'kanban'"
        :tasks="tasks"
        @open="openTask"
        @create="createTask"
      />
      <TaskListView v-else-if="view === 'list'" :tasks="tasks" @open="openTask" />
      <TaskCalendar v-else :tasks="tasks" :today="today" @open="openTask" />
    </template>

    <TaskDialog
      v-model:open="dialogOpen"
      :task-id="dialogTaskId"
      :default-column="dialogColumn"
      :default-commission-id="commissionId || undefined"
    />
  </div>
</template>
