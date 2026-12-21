<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import PriorityBadge from '@/components/shared/PriorityBadge.vue'
import { Card } from '@/components/ui/card'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import type { Task, TaskColumn } from '@/types/api'
import { formatDay } from '@/utils/format'
import { notifyError } from '@/utils/notify'
import { TASK_COLUMNS, useMoveTaskMutation } from './api'

// Lista na ordem do quadro; a coluna pode ser trocada direto na linha
defineProps<{ tasks: Task[] }>()
const emit = defineEmits<{ open: [id: string] }>()
const { t } = useI18n()
const move = useMoveTaskMutation()

async function changeColumn(task: Task, column: TaskColumn) {
  try {
    await move.mutateAsync({ id: task.id, column, after_id: null, before_id: null })
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <Card class="gap-0 overflow-x-auto p-0">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>{{ t('tasks.fields.title') }}</TableHead>
          <TableHead>{{ t('tasks.fields.column') }}</TableHead>
          <TableHead>{{ t('tasks.fields.priority') }}</TableHead>
          <TableHead>{{ t('tasks.fields.dueDate') }}</TableHead>
          <TableHead>{{ t('tasks.fields.commission') }}</TableHead>
          <TableHead class="text-right">{{ t('tasks.subtasks.title') }}</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="task in tasks" :key="task.id" data-testid="task-row">
          <TableCell class="max-w-64">
            <button
              type="button"
              class="truncate text-left font-medium hover:underline"
              :class="{ 'text-muted-foreground line-through': task.column === 'done' }"
              @click="emit('open', task.id)"
            >
              {{ task.title }}
            </button>
            <p v-if="task.assignee" class="truncate text-xs text-muted-foreground">
              {{ task.assignee.name }}
            </p>
          </TableCell>
          <TableCell>
            <NativeSelect
              :model-value="task.column"
              size="sm"
              class="w-36"
              :aria-label="`${t('tasks.fields.column')}: ${task.title}`"
              @update:model-value="(v) => changeColumn(task, v as TaskColumn)"
            >
              <NativeSelectOption v-for="c in TASK_COLUMNS" :key="c" :value="c">
                {{ t(`columns.${c}`) }}
              </NativeSelectOption>
            </NativeSelect>
          </TableCell>
          <TableCell><PriorityBadge :priority="task.priority" /></TableCell>
          <TableCell :class="task.is_overdue ? 'text-destructive' : 'text-muted-foreground'">
            {{ task.due_date ? formatDay(task.due_date) : '—' }}
          </TableCell>
          <TableCell class="max-w-48 truncate text-muted-foreground">
            {{ task.commission?.title ?? '—' }}
          </TableCell>
          <TableCell class="text-right text-muted-foreground tabular-nums">
            {{ task.subtasks_count ? `${task.subtasks_done_count}/${task.subtasks_count}` : '—' }}
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </Card>
</template>
