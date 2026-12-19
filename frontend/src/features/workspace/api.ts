import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed } from 'vue'
import { http } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import type { ApiResponse, Currency, Workspace } from '@/types/api'

export interface UpdateWorkspaceInput {
  name?: string
  default_currency?: Currency
  timezone?: string
}

// A chave inclui o workspace ativo: trocar de workspace nunca reaproveita dados do outro
export function useCurrentWorkspaceQuery() {
  const session = useSessionStore()
  return useQuery({
    queryKey: computed(() => ['workspace', session.currentWorkspace?.id]),
    queryFn: async () => (await http.get<ApiResponse<Workspace>>('/workspace')).data.data,
    enabled: computed(() => !!session.currentWorkspace),
  })
}

export function useUpdateWorkspaceMutation() {
  const session = useSessionStore()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: UpdateWorkspaceInput) =>
      (await http.patch<ApiResponse<Workspace>>('/workspace', input)).data.data,
    onSuccess: (workspace) => {
      queryClient.setQueryData(['workspace', workspace.id], workspace)
      session.updateWorkspace(workspace)
    },
  })
}
