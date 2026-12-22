<script setup lang="ts">
import { currentLocale } from '@/i18n'
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
import type { Task } from '@/types/api'

// Calendário mensal pelos prazos das tarefas
const props = defineProps<{ tasks: Task[]; today: string }>()
const emit = defineEmits<{ open: [id: string] }>()
const { t } = useI18n()

const MAX_PER_DAY = 3
const [ty, tm] = props.today.split('-').map(Number) as [number, number]
const cursor = ref({ year: ty, month: tm - 1 })

const title = computed(() =>
  new Intl.DateTimeFormat(currentLocale(), {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
  }).format(Date.UTC(cursor.value.year, cursor.value.month, 1)),
)

const weekdays = computed(() =>
  Array.from({ length: 7 }, (_, i) =>
    new Intl.DateTimeFormat(currentLocale(), { weekday: 'short', timeZone: 'UTC' }).format(
      Date.UTC(2023, 0, 1 + i), // 1/1/2023 foi domingo
    ),
  ),
)

const iso = (d: Date) => d.toISOString().slice(0, 10)

// 6 semanas a partir do domingo anterior ao dia 1
const days = computed(() => {
  const first = new Date(Date.UTC(cursor.value.year, cursor.value.month, 1))
  const start = new Date(first)
  start.setUTCDate(1 - first.getUTCDay())
  return Array.from({ length: 42 }, (_, i) => {
    const d = new Date(start)
    d.setUTCDate(start.getUTCDate() + i)
    return { date: iso(d), day: d.getUTCDate(), inMonth: d.getUTCMonth() === cursor.value.month }
  })
})

const byDay = computed(() => {
  const map = new Map<string, Task[]>()
  for (const task of props.tasks) {
    if (!task.due_date) continue
    map.set(task.due_date, [...(map.get(task.due_date) ?? []), task])
  }
  return map
})

const withoutDue = computed(() => props.tasks.filter((task) => !task.due_date).length)

function shift(delta: number) {
  const m = cursor.value.month + delta
  cursor.value = { year: cursor.value.year + Math.floor(m / 12), month: ((m % 12) + 12) % 12 }
}
function goToday() {
  cursor.value = { year: ty, month: tm - 1 }
}
</script>

<template>
  <div class="grid gap-3">
    <div class="flex items-center gap-2">
      <h3 class="text-lg font-semibold first-letter:uppercase">{{ title }}</h3>
      <div class="ml-auto flex items-center gap-1">
        <Button variant="outline" size="sm" @click="goToday">{{
          t('tasks.calendar.today')
        }}</Button>
        <Button
          variant="outline"
          size="icon-sm"
          :aria-label="t('tasks.calendar.previous')"
          @click="shift(-1)"
        >
          <ChevronLeft />
        </Button>
        <Button
          variant="outline"
          size="icon-sm"
          :aria-label="t('tasks.calendar.next')"
          @click="shift(1)"
        >
          <ChevronRight />
        </Button>
      </div>
    </div>

    <div class="overflow-x-auto">
      <div
        class="grid min-w-[42rem] grid-cols-7 overflow-hidden rounded-xl border border-border"
        data-testid="calendar"
      >
        <div
          v-for="w in weekdays"
          :key="w"
          class="border-b border-border bg-secondary/40 px-2 py-1.5 text-xs font-medium text-muted-foreground capitalize"
        >
          {{ w }}
        </div>
        <div
          v-for="d in days"
          :key="d.date"
          class="min-h-24 border-b border-l border-border p-1.5 [&:nth-child(7n+1)]:border-l-0"
          :class="{ 'bg-secondary/20 text-muted-foreground': !d.inMonth }"
        >
          <span
            class="inline-flex size-6 items-center justify-center rounded-full text-xs"
            :class="{ 'bg-primary font-semibold text-primary-foreground': d.date === today }"
          >
            {{ d.day }}
          </span>
          <ul class="mt-1 grid gap-1">
            <li v-for="task in (byDay.get(d.date) ?? []).slice(0, MAX_PER_DAY)" :key="task.id">
              <button
                type="button"
                class="block w-full truncate rounded px-1.5 py-0.5 text-left text-xs"
                :class="
                  task.column === 'done'
                    ? 'bg-success/15 text-success line-through'
                    : task.is_overdue
                      ? 'bg-destructive/15 text-destructive'
                      : 'bg-primary/15 text-primary-text'
                "
                @click="emit('open', task.id)"
              >
                {{ task.title }}
              </button>
            </li>
            <li
              v-if="(byDay.get(d.date)?.length ?? 0) > MAX_PER_DAY"
              class="px-1.5 text-xs text-muted-foreground"
            >
              {{ t('tasks.calendar.more', { n: (byDay.get(d.date)?.length ?? 0) - MAX_PER_DAY }) }}
            </li>
          </ul>
        </div>
      </div>
    </div>

    <p v-if="withoutDue" class="text-sm text-muted-foreground">
      {{ t('tasks.calendar.noDue', withoutDue) }}
    </p>
  </div>
</template>
