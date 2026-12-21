import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { http } from '@/services/http'
import type { AccountDeletion, ApiResponse, DataExport } from '@/types/api'

// Dados da própria conta (LGPD): não dependem do estúdio ativo
export function useExportsQuery() {
  return useQuery({
    queryKey: ['account', 'exports'],
    queryFn: async () => (await http.get<ApiResponse<DataExport[]>>('/account/exports')).data.data,
    // Enquanto o ZIP está sendo montado, confere de novo a cada 3 s
    refetchInterval: (query) =>
      query.state.data?.some((e) => e.status === 'pending') ? 3000 : false,
  })
}

export function useRequestExportMutation() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async () =>
      (await http.post<ApiResponse<DataExport>>('/account/exports')).data.data,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['account', 'exports'] }),
  })
}

export function useDeletionQuery() {
  return useQuery({
    queryKey: ['account', 'deletion'],
    queryFn: async () =>
      (await http.get<ApiResponse<AccountDeletion>>('/account/deletion')).data.data,
  })
}

export async function deleteAccount(password: string): Promise<void> {
  await http.delete('/account', { data: { password } })
}

export function downloadUrl(id: string): string {
  return `/api/v1/account/exports/${id}/download`
}
