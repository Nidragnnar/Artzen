import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { cleanParams } from '@/features/clients/api'
import { http } from '@/services/http'
import type {
  ActivityLog,
  ApiResponse,
  Commission,
  CommissionReference,
  CommissionStatus,
  CommissionUpdate,
  Currency,
  Paginated,
  Priority,
} from '@/types/api'

export interface CommissionFilters {
  q?: string
  status?: CommissionStatus | ''
  client_id?: string
  priority?: Priority | ''
  archived?: 'exclude' | 'only' | 'include'
  overdue?: boolean
  // me, none ou o ID de alguém da equipe
  assignee?: string
  sort?: 'created_at' | 'due_date' | 'price_amount' | 'title' | 'status_changed_at'
  direction?: 'asc' | 'desc'
  page?: number
  per_page?: number
}

export interface CommissionInput {
  client_id: string
  title: string
  description: string | null
  category: string | null
  price_amount: number
  currency: Currency
  due_date: string | null
  priority: Priority
  assignee_id: string | null
  internal_notes: string | null
  delivery_info: string | null
  references: CommissionReference[]
  status?: CommissionStatus
}

export function useCommissionsQuery(filters: MaybeRefOrGetter<CommissionFilters>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['commissions', ws.value, 'list', toValue(filters)]),
    queryFn: async () => {
      const { status, ...rest } = toValue(filters)
      const params = { ...cleanParams(rest), ...(status ? { 'status[]': status } : {}) }
      return (await http.get<Paginated<Commission>>('/commissions', { params })).data
    },
    placeholderData: keepPreviousData,
  })
}

export function useCommissionQuery(id: MaybeRefOrGetter<string>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['commissions', ws.value, 'detail', toValue(id)]),
    queryFn: async () =>
      (await http.get<ApiResponse<Commission>>(`/commissions/${toValue(id)}`)).data.data,
  })
}

export function useCommissionUpdatesQuery(id: MaybeRefOrGetter<string>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['commissions', ws.value, 'updates', toValue(id)]),
    queryFn: async () =>
      (await http.get<ApiResponse<CommissionUpdate[]>>(`/commissions/${toValue(id)}/updates`)).data
        .data,
  })
}

export function useCommissionActivityQuery(id: MaybeRefOrGetter<string>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['commissions', ws.value, 'activity', toValue(id)]),
    queryFn: async () =>
      (await http.get<ApiResponse<ActivityLog[]>>(`/commissions/${toValue(id)}/activity`)).data
        .data,
  })
}

// Comissões aparecem em clientes, tarefas e indicadores: renova tudo que depende delas
function useInvalidateCommissions() {
  const queryClient = useQueryClient()
  return () =>
    Promise.all(
      ['commissions', 'clients', 'tasks', 'dashboard', 'transactions', 'finance', 'files'].map(
        (key) => queryClient.invalidateQueries({ queryKey: [key] }),
      ),
    )
}

function commissionMutation<V>(request: (vars: V) => Promise<Commission>) {
  const invalidate = useInvalidateCommissions()
  return useMutation({ mutationFn: request, onSuccess: invalidate })
}

export function useSaveCommissionMutation() {
  return commissionMutation(async ({ id, input }: { id?: string; input: CommissionInput }) =>
    id
      ? (await http.put<ApiResponse<Commission>>(`/commissions/${id}`, input)).data.data
      : (await http.post<ApiResponse<Commission>>('/commissions', input)).data.data,
  )
}

export function useChangeStatusMutation() {
  return commissionMutation(
    async ({ id, status, note }: { id: string; status: CommissionStatus; note?: string }) =>
      (await http.post<ApiResponse<Commission>>(`/commissions/${id}/status`, { status, note })).data
        .data,
  )
}

export function useDuplicateCommissionMutation() {
  return commissionMutation(
    async (id: string) =>
      (await http.post<ApiResponse<Commission>>(`/commissions/${id}/duplicate`)).data.data,
  )
}

export function useArchiveCommissionMutation() {
  return commissionMutation(
    async ({ id, archived }: { id: string; archived: boolean }) =>
      (archived
        ? await http.post<ApiResponse<Commission>>(`/commissions/${id}/archive`)
        : await http.delete<ApiResponse<Commission>>(`/commissions/${id}/archive`)
      ).data.data,
  )
}

export function useDeleteCommissionMutation() {
  const invalidate = useInvalidateCommissions()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/commissions/${id}`)
    },
    onSuccess: invalidate,
  })
}

export function useAddUpdateMutation() {
  const invalidate = useInvalidateCommissions()
  return useMutation({
    mutationFn: async ({
      id,
      body,
      progress_percent,
      visible_to_client = false,
    }: {
      id: string
      body: string | null
      progress_percent: number | null
      visible_to_client?: boolean
    }) =>
      (
        await http.post<ApiResponse<CommissionUpdate>>(`/commissions/${id}/updates`, {
          body,
          progress_percent,
          visible_to_client,
        })
      ).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteUpdateMutation() {
  const invalidate = useInvalidateCommissions()
  return useMutation({
    mutationFn: async ({ id, updateId }: { id: string; updateId: string }) => {
      await http.delete(`/commissions/${id}/updates/${updateId}`)
    },
    onSuccess: invalidate,
  })
}

// Mostra ou esconde a atualização no portal do cliente
export function useUpdateVisibilityMutation() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (vars: { id: string; updateId: string; visible: boolean }) =>
      (
        await http.patch<ApiResponse<CommissionUpdate>>(
          `/commissions/${vars.id}/updates/${vars.updateId}`,
          { visible_to_client: vars.visible },
        )
      ).data.data,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['commissions'] }),
  })
}
