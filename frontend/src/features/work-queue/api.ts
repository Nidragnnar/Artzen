import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { cleanParams } from '@/features/clients/api'
import { http } from '@/services/http'
import type { ApiResponse, Priority, Subtask, Task, TaskColumn } from '@/types/api'

export const TASK_COLUMNS: TaskColumn[] = ['backlog', 'todo', 'in_progress', 'review', 'done']

// Mesmo limite do backend (TaskController::MAX_TASKS)
export const MAX_TASKS = 1000

export interface TaskFilters {
  q?: string
  commission_id?: string
  priority?: Priority | ''
  due_from?: string
  due_to?: string
  // me, none ou o ID de alguém da equipe
  assignee?: string
}

export interface TaskInput {
  title: string
  description: string | null
  commission_id: string | null
  priority: Priority
  due_date: string | null
  assignee_id: string | null
  column?: TaskColumn
}

export interface MoveInput {
  id: string
  column: TaskColumn
  after_id: string | null
  before_id: string | null
}

export function useTasksQuery(filters: MaybeRefOrGetter<TaskFilters>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['tasks', ws.value, 'list', toValue(filters)]),
    queryFn: async () =>
      (await http.get<ApiResponse<Task[]>>('/tasks', { params: cleanParams(toValue(filters)) }))
        .data.data,
  })
}

export function useTaskQuery(id: MaybeRefOrGetter<string | null>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['tasks', ws.value, 'detail', toValue(id)]),
    queryFn: async () => (await http.get<ApiResponse<Task>>(`/tasks/${toValue(id)}`)).data.data,
    enabled: computed(() => !!toValue(id)),
  })
}

function useInvalidateTasks() {
  const queryClient = useQueryClient()
  return () =>
    Promise.all(
      ['tasks', 'commissions', 'dashboard'].map((key) =>
        queryClient.invalidateQueries({ queryKey: [key] }),
      ),
    )
}

export function useSaveTaskMutation() {
  const invalidate = useInvalidateTasks()
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: TaskInput }) =>
      id
        ? (await http.patch<ApiResponse<Task>>(`/tasks/${id}`, input)).data.data
        : (await http.post<ApiResponse<Task>>('/tasks', input)).data.data,
    onSuccess: invalidate,
  })
}

export function useMoveTaskMutation() {
  const invalidate = useInvalidateTasks()
  return useMutation({
    mutationFn: async ({ id, ...body }: MoveInput) =>
      (await http.post<ApiResponse<Task>>(`/tasks/${id}/move`, body)).data.data,
    // Sucesso ou erro: o quadro volta a refletir o banco
    onSettled: invalidate,
  })
}

export function useDeleteTaskMutation() {
  const invalidate = useInvalidateTasks()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/tasks/${id}`)
    },
    onSuccess: invalidate,
  })
}

export function useSubtaskMutations() {
  const invalidate = useInvalidateTasks()
  const add = useMutation({
    mutationFn: async ({ taskId, title }: { taskId: string; title: string }) =>
      (await http.post<ApiResponse<Subtask>>(`/tasks/${taskId}/subtasks`, { title })).data.data,
    onSuccess: invalidate,
  })
  const update = useMutation({
    mutationFn: async ({
      taskId,
      id,
      ...body
    }: {
      taskId: string
      id: string
      is_done?: boolean
      title?: string
    }) =>
      (await http.patch<ApiResponse<Subtask>>(`/tasks/${taskId}/subtasks/${id}`, body)).data.data,
    onSuccess: invalidate,
  })
  const remove = useMutation({
    mutationFn: async ({ taskId, id }: { taskId: string; id: string }) => {
      await http.delete(`/tasks/${taskId}/subtasks/${id}`)
    },
    onSuccess: invalidate,
  })
  return { add, update, remove }
}
