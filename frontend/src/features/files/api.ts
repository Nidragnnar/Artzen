import { currentLocale } from '@/i18n'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { cleanParams } from '@/features/clients/api'
import { http } from '@/services/http'
import type { ApiResponse, FilesPage, StoredFile } from '@/types/api'

export interface FileFilters {
  q?: string
  commission_id?: string
  client_id?: string
  kind?: 'image' | 'other' | ''
  tag?: string
  page?: number
  per_page?: number
}

export interface FileUpdate {
  original_name?: string
  commission_id?: string | null
  client_id?: string | null
  client_visible?: boolean
  tags?: string[]
}

export function useFilesQuery(filters: MaybeRefOrGetter<FileFilters>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['files', ws.value, 'list', toValue(filters)]),
    queryFn: async () =>
      (await http.get<FilesPage>('/files', { params: cleanParams(toValue(filters)) })).data,
    placeholderData: keepPreviousData,
    // Links de prévia expiram (30 min no backend): renova antes disso
    staleTime: 60_000,
    refetchInterval: 20 * 60_000,
  })
}

export function useFileTagsQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['files', ws.value, 'tags']),
    queryFn: async () => (await http.get<ApiResponse<string[]>>('/files/tags')).data.data,
  })
}

// Espera só a biblioteca; histórico de cliente/comissão e Visão geral atualizam em segundo plano
function useInvalidateFiles() {
  const queryClient = useQueryClient()
  return () => {
    for (const key of ['clients', 'commissions', 'dashboard']) {
      void queryClient.invalidateQueries({ queryKey: [key] })
    }
    return queryClient.invalidateQueries({ queryKey: ['files'] })
  }
}

// Envio com progresso; prazo maior que o padrão (arquivos grandes)
export async function uploadFile(
  file: File,
  data: { commission_id?: string; client_id?: string; tags?: string[] },
  onProgress?: (percent: number) => void,
): Promise<StoredFile> {
  const form = new FormData()
  form.append('file', file)
  if (data.commission_id) form.append('commission_id', data.commission_id)
  if (data.client_id) form.append('client_id', data.client_id)
  data.tags?.forEach((tag) => form.append('tags[]', tag))
  const response = await http.post<ApiResponse<StoredFile>>('/files', form, {
    timeout: 10 * 60_000,
    onUploadProgress: (event) => {
      if (event.total) onProgress?.(Math.round((event.loaded / event.total) * 100))
    },
  })
  return response.data.data
}

export function useUploadFileMutation() {
  const invalidate = useInvalidateFiles()
  return useMutation({
    mutationFn: (vars: {
      file: File
      data: { commission_id?: string; client_id?: string; tags?: string[] }
      onProgress?: (percent: number) => void
    }) => uploadFile(vars.file, vars.data, vars.onProgress),
    onSuccess: invalidate,
  })
}

export function useUpdateFileMutation() {
  const invalidate = useInvalidateFiles()
  return useMutation({
    mutationFn: async ({ id, input }: { id: string; input: FileUpdate }) =>
      (await http.patch<ApiResponse<StoredFile>>(`/files/${id}`, input)).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteFileMutation() {
  const invalidate = useInvalidateFiles()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/files/${id}`)
    },
    onSuccess: invalidate,
  })
}

// Tamanho legível ("1,5 MB")
export function formatBytes(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`
  const units = ['KB', 'MB', 'GB']
  let value = bytes / 1024
  let unit = 0
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024
    unit++
  }
  return `${value.toLocaleString(currentLocale(), { maximumFractionDigits: 1 })} ${units[unit]}`
}
