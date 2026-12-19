import { useQuery } from '@tanstack/vue-query'
import { computed } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { http } from '@/services/http'
import type { ApiResponse, Dashboard } from '@/types/api'

export function useDashboardQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['dashboard', ws.value]),
    queryFn: async () => (await http.get<ApiResponse<Dashboard>>('/dashboard')).data.data,
  })
}
