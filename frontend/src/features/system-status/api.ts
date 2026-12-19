import { useQuery } from '@tanstack/vue-query'
import { http } from '@/services/http'
import type { ApiResponse, HealthReport } from '@/types/api'

// 503 também traz o relatório (sistema degradado), então não é tratado como falha
export async function fetchHealth(): Promise<HealthReport> {
  const response = await http.get<ApiResponse<HealthReport>>('/health', {
    validateStatus: (status) => status === 200 || status === 503,
  })
  return response.data.data
}

export function useHealthQuery() {
  return useQuery({
    queryKey: ['system', 'health'],
    queryFn: fetchHealth,
    refetchInterval: 30_000,
  })
}
