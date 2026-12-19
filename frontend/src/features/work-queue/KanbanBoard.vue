<script setup lang="ts">
import { Plus } from '@lucide/vue'
import { nextTick, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { VueDraggable } from 'vue-draggable-plus'
import { Button } from '@/components/ui/button'
import type { Task, TaskColumn } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { TASK_COLUMNS, useMoveTaskMutation } from './api'
import TaskCard from './TaskCard.vue'

// Quadro Kanban: arrastar e soltar (ou menu do cartão) move e reordena no backend
const props = defineProps<{ tasks: Task[] }>()
const emit = defineEmits<{ open: [id: string]; create: [column: TaskColumn] }>()
const { t } = useI18n()
const move = useMoveTaskMutation()

// Cópia local por coluna: muda na hora ao soltar e volta ao estado do banco depois
const columns = reactive(
  Object.fromEntries(TASK_COLUMNS.map((c) => [c, [] as Task[]])) as Record<TaskColumn, Task[]>,
)
const dragging = ref(false)

function sync(tasks: Task[]) {
  for (const c of TASK_COLUMNS) columns[c] = tasks.filter((task) => task.column === c)
}
watch(
  () => props.tasks,
  (tasks) => {
    if (!dragging.value) sync(tasks)
  },
  { immediate: true },
)

async function persist(id: string, column: TaskColumn) {
  const list = columns[column]
  const index = list.findIndex((task) => task.id === id)
  try {
    await move.mutateAsync({
      id,
      column,
      after_id: list[index - 1]?.id ?? null,
      before_id: list[index + 1]?.id ?? null,
    })
  } catch (e) {
    notifyError(e)
    sync(props.tasks)
  }
}

// Soltou o cartão: descobre onde ele ficou e grava
async function onEnd(event: {
  item: HTMLElement
  from: HTMLElement
  to: HTMLElement
  oldIndex?: number
  newIndex?: number
}) {
  await nextTick()
  dragging.value = false
  const id = event.item.dataset.id
  const column = event.to.dataset.column as TaskColumn | undefined
  if (!id || !column) return
  if (event.from === event.to && event.oldIndex === event.newIndex) return
  const moved = columns[column].find((task) => task.id === id)
  if (moved) moved.column = column
  await persist(id, column)
}

// Alternativas sem arrastar (menu do cartão)
async function moveToColumn(task: Task, column: TaskColumn) {
  columns[task.column] = columns[task.column].filter((x) => x.id !== task.id)
  columns[column] = [...columns[column], { ...task, column }]
  await persist(task.id, column)
}

async function moveBy(task: Task, delta: -1 | 1) {
  const list = [...columns[task.column]]
  const index = list.findIndex((x) => x.id === task.id)
  const target = index + delta
  if (target < 0 || target >= list.length) return
  list.splice(index, 1)
  list.splice(target, 0, task)
  columns[task.column] = list
  await persist(task.id, task.column)
}
</script>

<template>
  <div class="-mx-4 overflow-x-auto px-4 pb-2 md:-mx-6 md:px-6">
    <div class="grid min-w-max auto-cols-[17rem] grid-flow-col gap-3" data-testid="kanban">
      <section
        v-for="column in TASK_COLUMNS"
        :key="column"
        class="flex max-h-[calc(100svh-15rem)] min-h-48 flex-col rounded-xl bg-secondary/40 p-2"
        :aria-label="t(`columns.${column}`)"
      >
        <header class="flex items-center justify-between px-1.5 py-1">
          <h3 class="text-sm font-medium">
            {{ t(`columns.${column}`) }}
            <span class="ml-1 text-xs text-muted-foreground">{{ columns[column].length }}</span>
          </h3>
          <Button
            variant="ghost"
            size="icon-sm"
            :aria-label="t('tasks.addToColumn', { column: t(`columns.${column}`) })"
            @click="emit('create', column)"
          >
            <Plus />
          </Button>
        </header>

        <VueDraggable
          v-model="columns[column]"
          group="tasks"
          :animation="150"
          ghost-class="opacity-40"
          :data-column="column"
          :data-testid="`column-${column}`"
          class="flex min-h-16 flex-1 flex-col gap-2 overflow-y-auto p-0.5"
          @start="dragging = true"
          @end="onEnd"
        >
          <TaskCard
            v-for="(task, i) in columns[column]"
            :key="task.id"
            :task="task"
            :can-move-up="i > 0"
            :can-move-down="i < columns[column].length - 1"
            @open="emit('open', task.id)"
            @move-to="(c) => moveToColumn(task, c)"
            @move-up="moveBy(task, -1)"
            @move-down="moveBy(task, 1)"
          />
        </VueDraggable>
        <p
          v-if="columns[column].length === 0"
          class="pointer-events-none -mt-12 mb-4 text-center text-xs text-muted-foreground"
        >
          {{ t('tasks.emptyColumn') }}
        </p>
      </section>
    </div>
  </div>
</template>
