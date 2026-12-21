<script setup lang="ts">
import { Plus, Trash2, X } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Textarea } from '@/components/ui/textarea'
import { useZodForm } from '@/composables/useZodForm'
import { useCommissionsQuery } from '@/features/commissions/api'
import { PRIORITIES } from '@/features/commissions/constants'
import { useAssigneeOptions } from '@/features/team/api'
import AssigneeSelect from '@/features/team/AssigneeSelect.vue'
import type { Priority, Task, TaskColumn } from '@/types/api'
import { notifyError } from '@/utils/notify'
import {
  TASK_COLUMNS,
  useDeleteTaskMutation,
  useMoveTaskMutation,
  useSaveTaskMutation,
  useSubtaskMutations,
  useTaskQuery,
} from './api'

// Criar tarefa (sem taskId) ou ver/editar uma existente, com subtarefas
const props = defineProps<{
  taskId?: string | null
  defaultColumn?: TaskColumn
  defaultCommissionId?: string
}>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()

const editing = computed(() => !!props.taskId)
const { data: task } = useTaskQuery(() => (open.value ? (props.taskId ?? null) : null))
const commissions = useCommissionsQuery(() => ({ per_page: 100, sort: 'created_at' as const }))
const save = useSaveTaskMutation()
const move = useMoveTaskMutation()
const remove = useDeleteTaskMutation()
const subtasks = useSubtaskMutations()
const assignees = useAssigneeOptions()

const schema = z.object({
  title: z
    .string()
    .trim()
    .min(1, t('validation.required'))
    .max(200, t('validation.max', { max: 200 })),
  description: z
    .string()
    .trim()
    .max(10000, t('validation.max', { max: 10000 }))
    .transform((v) => v || null),
  commission_id: z.string().transform((v) => v || null),
  priority: z.enum(['low', 'normal', 'high', 'urgent']),
  due_date: z.string().transform((v) => v || null),
  assignee_id: z.string().transform((v) => v || null),
  column: z.enum(['backlog', 'todo', 'in_progress', 'review', 'done']),
})

const { values, errors, formError, submitting, submit } = useZodForm(schema, {
  title: '',
  description: '',
  commission_id: '',
  priority: 'normal',
  due_date: '',
  assignee_id: '',
  column: 'backlog',
})

function fill(source?: Task | null) {
  values.title = source?.title ?? ''
  values.description = source?.description ?? ''
  values.commission_id = source?.commission_id ?? props.defaultCommissionId ?? ''
  values.priority = source?.priority ?? 'normal'
  values.due_date = source?.due_date ?? ''
  values.assignee_id = source?.assignee_id ?? ''
  values.column = source?.column ?? props.defaultColumn ?? 'backlog'
  errors.value = {}
  formError.value = null
}

watch(open, (isOpen) => {
  if (isOpen) fill(editing.value ? task.value : null)
})
// Detalhe chegou depois de abrir: preenche
watch(task, (loaded, previous) => {
  if (open.value && loaded && loaded.id !== previous?.id) fill(loaded)
})

function onSubmit() {
  submit(async (data) => {
    const input = {
      title: data.title,
      description: data.description,
      commission_id: data.commission_id,
      priority: data.priority as Priority,
      due_date: data.due_date,
      assignee_id: data.assignee_id,
    }
    if (editing.value && props.taskId) {
      await save.mutateAsync({ id: props.taskId, input })
      // Coluna muda pelo endpoint de mover (vai para o fim da coluna nova)
      if (task.value && data.column !== task.value.column) {
        await move.mutateAsync({
          id: props.taskId,
          column: data.column,
          after_id: null,
          before_id: null,
        })
      }
      toast.success(t('tasks.saved'))
    } else {
      await save.mutateAsync({ input: { ...input, column: data.column } })
      toast.success(t('tasks.created'))
    }
    open.value = false
  })
}

// Subtarefas
const newSubtask = ref('')
const subtaskList = computed(() => task.value?.subtasks ?? [])

async function addSubtask() {
  const title = newSubtask.value.trim()
  if (!title || !props.taskId) return
  try {
    await subtasks.add.mutateAsync({ taskId: props.taskId, title })
    newSubtask.value = ''
  } catch (e) {
    notifyError(e)
  }
}

async function toggleSubtask(id: string, done: boolean) {
  if (!props.taskId) return
  try {
    await subtasks.update.mutateAsync({ taskId: props.taskId, id, is_done: done })
  } catch (e) {
    notifyError(e)
  }
}

async function removeSubtask(id: string) {
  if (!props.taskId) return
  try {
    await subtasks.remove.mutateAsync({ taskId: props.taskId, id })
  } catch (e) {
    notifyError(e)
  }
}

const deleteOpen = ref(false)
async function onDelete() {
  if (!props.taskId) return
  try {
    await remove.mutateAsync(props.taskId)
    toast.success(t('tasks.deleted'))
    deleteOpen.value = false
    open.value = false
  } catch (e) {
    deleteOpen.value = false
    notifyError(e)
  }
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="max-h-[90svh] overflow-y-auto sm:max-w-lg">
      <DialogHeader>
        <DialogTitle>{{ editing ? t('tasks.edit') : t('tasks.new') }}</DialogTitle>
        <DialogDescription>{{ t('tasks.subtitle') }}</DialogDescription>
      </DialogHeader>

      <form id="task-form" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <p
          v-if="formError"
          role="alert"
          class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
          {{ formError }}
        </p>

        <FormField id="t-title" :label="t('tasks.fields.title')" :error="errors.title">
          <template #default="{ invalid, describedBy }">
            <Input
              id="t-title"
              v-model="values.title"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
              autocomplete="off"
            />
          </template>
        </FormField>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField id="t-column" :label="t('tasks.fields.column')">
            <NativeSelect id="t-column" v-model="values.column" class="w-full">
              <NativeSelectOption v-for="c in TASK_COLUMNS" :key="c" :value="c">
                {{ t(`columns.${c}`) }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
          <FormField id="t-priority" :label="t('tasks.fields.priority')">
            <NativeSelect id="t-priority" v-model="values.priority" class="w-full">
              <NativeSelectOption v-for="p in PRIORITIES" :key="p" :value="p">
                {{ t(`priorities.${p}`) }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="t-due"
            :label="t('tasks.fields.dueDate')"
            :error="errors.due_date"
            optional
          >
            <Input id="t-due" v-model="values.due_date" type="date" />
          </FormField>
          <FormField
            id="t-commission"
            :label="t('tasks.fields.commission')"
            :error="errors.commission_id"
            optional
          >
            <NativeSelect id="t-commission" v-model="values.commission_id" class="w-full">
              <NativeSelectOption value="">{{ t('tasks.noCommission') }}</NativeSelectOption>
              <NativeSelectOption
                v-for="c in commissions.data.value?.data"
                :key="c.id"
                :value="c.id"
              >
                {{ c.title }}
              </NativeSelectOption>
            </NativeSelect>
          </FormField>
        </div>

        <FormField
          v-if="assignees.enabled.value"
          id="t-assignee"
          :label="t('assignee.label')"
          :error="errors.assignee_id"
          :hint="t('assignee.hint')"
          optional
        >
          <AssigneeSelect id="t-assignee" v-model="values.assignee_id" />
        </FormField>

        <FormField
          id="t-description"
          :label="t('tasks.fields.description')"
          :error="errors.description"
          optional
        >
          <Textarea id="t-description" v-model="values.description" rows="3" />
        </FormField>
      </form>

      <!-- Subtarefas: só depois que a tarefa existe -->
      <section v-if="editing" class="grid gap-2">
        <h3 class="text-sm font-medium">{{ t('tasks.subtasks.title') }}</h3>
        <ul class="grid gap-1" data-testid="subtasks">
          <li v-for="s in subtaskList" :key="s.id" class="group flex items-center gap-2">
            <Checkbox
              :id="`sub-${s.id}`"
              :model-value="s.is_done"
              @update:model-value="(v) => toggleSubtask(s.id, v === true)"
            />
            <label
              :for="`sub-${s.id}`"
              class="flex-1 text-sm"
              :class="{ 'text-muted-foreground line-through': s.is_done }"
            >
              {{ s.title }}
            </label>
            <Button
              variant="ghost"
              size="icon-sm"
              class="opacity-60 group-hover:opacity-100"
              :aria-label="t('tasks.subtasks.delete')"
              @click="removeSubtask(s.id)"
            >
              <X />
            </Button>
          </li>
        </ul>
        <form class="flex gap-2" @submit.prevent="addSubtask">
          <Input
            v-model="newSubtask"
            :placeholder="t('tasks.subtasks.placeholder')"
            :aria-label="t('tasks.subtasks.placeholder')"
            maxlength="200"
          />
          <Button type="submit" variant="outline" :disabled="subtasks.add.isPending.value">
            <Plus />
            <span class="sr-only sm:not-sr-only">{{ t('tasks.subtasks.add') }}</span>
          </Button>
        </form>
      </section>

      <DialogFooter class="sm:justify-between">
        <Button v-if="editing" variant="ghost" class="text-destructive" @click="deleteOpen = true">
          <Trash2 />
          {{ t('common.delete') }}
        </Button>
        <div class="flex gap-2 sm:ml-auto">
          <Button variant="outline" :disabled="submitting" @click="open = false">
            {{ t('common.cancel') }}
          </Button>
          <Button type="submit" form="task-form" :disabled="submitting">
            {{ submitting ? t('common.saving') : t('common.save') }}
          </Button>
        </div>
      </DialogFooter>
    </DialogContent>
  </Dialog>

  <ConfirmDialog
    v-model:open="deleteOpen"
    :title="t('tasks.deleteTitle', { title: task?.title ?? '' })"
    :description="t('tasks.deleteText')"
    :loading="remove.isPending.value"
    @confirm="onDelete"
  />
</template>
