import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { http } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import type {
  ApiResponse,
  Billing,
  LimitKey,
  Onboarding,
  Plan,
  PlanCode,
  PlanFeature,
  Workspace,
} from '@/types/api'

export function usePlansQuery() {
  return useQuery({
    queryKey: ['plans'],
    queryFn: async () => (await http.get<ApiResponse<Plan[]>>('/plans')).data.data,
    staleTime: 10 * 60_000,
  })
}

export function useBillingQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['billing', ws.value]),
    queryFn: async () => (await http.get<ApiResponse<Billing>>('/billing')).data.data,
    // Uso muda a cada cadastro: sempre confere ao abrir
    staleTime: 0,
  })
}

// Recurso do plano em vigor (enquanto carrega, considera liberado: o backend decide de qualquer jeito)
export function usePlanFeature(feature: MaybeRefOrGetter<PlanFeature>) {
  const billing = useBillingQuery()
  return computed(() => {
    const plan = billing.data.value?.plan
    return plan ? plan.features.includes(toValue(feature)) : true
  })
}

// Trocou de plano: atualiza o nome do plano na barra lateral e libera os recursos na hora
function useRefreshPlan() {
  const queryClient = useQueryClient()
  const session = useSessionStore()
  return async () => {
    const workspace = (await http.get<ApiResponse<Workspace>>('/workspace')).data.data
    session.updateWorkspace(workspace)
    await queryClient.invalidateQueries({ queryKey: ['billing'] })
  }
}

export function useStartTrialMutation() {
  const refresh = useRefreshPlan()
  return useMutation({
    mutationFn: async () => {
      await http.post('/billing/trial')
    },
    onSuccess: refresh,
  })
}

export function useCancelSubscriptionMutation() {
  const refresh = useRefreshPlan()
  return useMutation({
    mutationFn: async () => {
      await http.post('/billing/cancel')
    },
    onSuccess: refresh,
  })
}

// Checkout e portal ficam no site do Stripe: a API devolve o endereço e o app vai para lá
export function useCheckoutMutation() {
  return useMutation({
    mutationFn: async (plan: PlanCode) =>
      (await http.post<ApiResponse<{ url: string }>>('/billing/checkout', { plan })).data.data.url,
    onSuccess: (url) => window.location.assign(url),
  })
}

export function usePortalMutation() {
  return useMutation({
    mutationFn: async () =>
      (await http.post<ApiResponse<{ url: string }>>('/billing/portal')).data.data.url,
    onSuccess: (url) => window.location.assign(url),
  })
}

export { useRefreshPlan }

export function useOnboardingQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['onboarding', ws.value]),
    queryFn: async () => (await http.get<ApiResponse<Onboarding>>('/onboarding')).data.data,
    staleTime: 0,
  })
}

export function useDismissOnboardingMutation() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async () => {
      await http.post('/onboarding/dismiss')
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['onboarding'] }),
  })
}

// Uso relativo ao limite (0–1); null = ilimitado. Armazenamento: bytes contra MB
export function usageRatio(key: LimitKey, used: number, limit: number | null): number | null {
  if (limit === null) return null
  const max = key === 'storage_mb' ? limit * 1024 * 1024 : limit
  if (max <= 0) return 1
  return Math.min(1, used / max)
}

// Uma casa decimal, sem ",0" sobrando (500 MB, 1,5 MB)
function decimal(n: number): string {
  return n.toFixed(1).replace(/\.0$/, '').replace('.', ',')
}

export function formatBytes(bytes: number): string {
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`
  if (bytes < 1024 ** 3) return `${decimal(bytes / 1024 ** 2)} MB`
  return `${decimal(bytes / 1024 ** 3)} GB`
}
