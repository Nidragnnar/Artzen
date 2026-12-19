import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { http } from '@/services/http'
import type {
  ActivityLog,
  ApiResponse,
  Client,
  ClientOption,
  ContactPlatform,
  Paginated,
} from '@/types/api'

export interface ClientFilters {
  q?: string
  platform?: ContactPlatform | ''
  sort?: 'name' | 'created_at' | 'commissions_count'
  direction?: 'asc' | 'desc'
  page?: number
  per_page?: number
}

export interface ClientInput {
  name: string
  email: string | null
  username: string | null
  contact_platform: ContactPlatform | null
  phone: string | null
  notes: string | null
}

// Remove filtros vazios da URL
export function cleanParams<T extends object>(params: T): Partial<T> {
  return Object.fromEntries(
    Object.entries(params).filter(
      ([, v]) => v !== '' && v !== undefined && v !== null && v !== false,
    ),
  ) as Partial<T>
}

export function useClientsQuery(filters: MaybeRefOrGetter<ClientFilters>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['clients', ws.value, 'list', toValue(filters)]),
    queryFn: async () =>
      (await http.get<Paginated<Client>>('/clients', { params: cleanParams(toValue(filters)) }))
        .data,
    placeholderData: keepPreviousData,
  })
}

export function useClientOptionsQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['clients', ws.value, 'options']),
    queryFn: async () =>
      (await http.get<ApiResponse<ClientOption[]>>('/clients/options')).data.data,
  })
}

export function useClientQuery(id: MaybeRefOrGetter<string>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['clients', ws.value, 'detail', toValue(id)]),
    queryFn: async () => (await http.get<ApiResponse<Client>>(`/clients/${toValue(id)}`)).data.data,
  })
}

export function useClientActivityQuery(id: MaybeRefOrGetter<string>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['clients', ws.value, 'activity', toValue(id)]),
    queryFn: async () =>
      (await http.get<ApiResponse<ActivityLog[]>>(`/clients/${toValue(id)}/activity`)).data.data,
  })
}

// Qualquer mudança em cliente renova listas, detalhes e indicadores
function useInvalidateClients() {
  const queryClient = useQueryClient()
  return () =>
    Promise.all([
      queryClient.invalidateQueries({ queryKey: ['clients'] }),
      queryClient.invalidateQueries({ queryKey: ['dashboard'] }),
    ])
}

export function useSaveClientMutation() {
  const invalidate = useInvalidateClients()
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: ClientInput }) =>
      id
        ? (await http.put<ApiResponse<Client>>(`/clients/${id}`, input)).data.data
        : (await http.post<ApiResponse<Client>>('/clients', input)).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteClientMutation() {
  const invalidate = useInvalidateClients()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/clients/${id}`)
    },
    onSuccess: invalidate,
  })
}
