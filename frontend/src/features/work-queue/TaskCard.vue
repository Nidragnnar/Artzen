<script setup lang="ts">
import { CalendarClock, ListChecks, MoreHorizontal, UserRound } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import PriorityBadge from '@/components/shared/PriorityBadge.vue'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import type { Task, TaskColumn } from '@/types/api'
import { formatShortDay } from '@/utils/format'
import { TASK_COLUMNS } from './api'

// Cartão do quadro. O menu "..." é a alternativa ao arrastar (teclado e leitores de tela).
defineProps<{ task: Task; canMoveUp: boolean; canMoveDown: boolean }>()
const emit = defineEmits<{
  open: []
  moveTo: [column: TaskColumn]
  moveUp: []
  moveDown: []
}>()
const { t } = useI18n()
</script>

<template>
  <div
    class="group relative cursor-grab rounded-lg border border-border bg-card p-3 shadow-xs transition-colors hover:border-primary/40 active:cursor-grabbing"
    :data-id="task.id"
    data-testid="task-card"
  >
    <button
      type="button"
      class="block w-full pr-7 text-left text-sm font-medium focus-visible:outline-none after:absolute after:inset-0 after:rounded-lg focus-visible:after:ring-2 focus-visible:after:ring-ring"
      @click="emit('open')"
    >
      <span :class="{ 'text-muted-foreground line-through': task.column === 'done' }">
        {{ task.title }}
      </span>
    </button>

    <p v-if="task.commission" class="mt-1 truncate text-xs text-muted-foreground">
      {{ task.commission.title }}
      <template v-if="task.commission.client_name">· {{ task.commission.client_name }}</template>
    </p>

    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
      <PriorityBadge :priority="task.priority" hide-normal />
      <span
        v-if="task.due_date"
        class="inline-flex items-center gap-1"
        :class="task.is_overdue ? 'text-destructive' : 'text-muted-foreground'"
      >
        <CalendarClock class="size-3.5" />
        {{ formatShortDay(task.due_date) }}
      </span>
      <span
        v-if="task.assignee"
        class="inline-flex min-w-0 items-center gap-1 text-muted-foreground"
        data-testid="task-assignee"
      >
        <UserRound class="size-3.5 shrink-0" />
        <span class="max-w-32 truncate">{{ task.assignee.name }}</span>
      </span>
      <span v-if="task.subtasks_count" class="inline-flex items-center gap-1 text-muted-foreground">
        <ListChecks class="size-3.5" />
        {{
          t('tasks.subtasks.progress', {
            done: task.subtasks_done_count,
            total: task.subtasks_count,
          })
        }}
      </span>
    </div>

    <DropdownMenu>
      <DropdownMenuTrigger as-child>
        <Button
          variant="ghost"
          size="icon-sm"
          class="absolute top-1.5 right-1.5 z-10 opacity-60 group-hover:opacity-100"
          :aria-label="`${t('common.actions')}: ${task.title}`"
        >
          <MoreHorizontal />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropdownMenuLabel class="text-xs text-muted-foreground">{{
          t('tasks.moveTo')
        }}</DropdownMenuLabel>
        <DropdownMenuItem
          v-for="c in TASK_COLUMNS"
          :key="c"
          :disabled="c === task.column"
          @select="emit('moveTo', c)"
        >
          {{ t(`columns.${c}`) }}
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem :disabled="!canMoveUp" @select="emit('moveUp')">
          {{ t('tasks.moveUp') }}
        </DropdownMenuItem>
        <DropdownMenuItem :disabled="!canMoveDown" @select="emit('moveDown')">
          {{ t('tasks.moveDown') }}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  </div>
</template>
