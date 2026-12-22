import { useQuery } from '@tanstack/vue-query'
import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { http } from '@/services/http'
import type { ApiResponse, StudiosOverview } from '@/types/api'

// Visão consolidada: não depende do estúdio ativo (ADR 0016)
export function useStudiosOverviewQuery(mine: MaybeRefOrGetter<boolean>) {
  return useQuery({
    queryKey: computed(() => ['studios-overview', toValue(mine)]),
    queryFn: async () =>
      (
        await http.get<ApiResponse<StudiosOverview>>('/studios/overview', {
          params: toValue(mine) ? { mine: 1 } : {},
        })
      ).data.data,
  })
}
