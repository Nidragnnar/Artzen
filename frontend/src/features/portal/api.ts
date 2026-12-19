import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import axios from 'axios'
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { http } from '@/services/http'
import type { ApiResponse, PortalView, ShareLink } from '@/types/api'

export function useShareLinksQuery(commissionId: MaybeRefOrGetter<string>) {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['commissions', ws.value, 'share-links', toValue(commissionId)]),
    queryFn: async () =>
      (
        await http.get<ApiResponse<ShareLink[]>>(
          `/commissions/${toValue(commissionId)}/share-links`,
        )
      ).data.data,
  })
}

// O endereço completo só existe nesta resposta: quem chama mostra e permite copiar
export function useCreateShareLinkMutation() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (vars: {
      commissionId: string
      label: string | null
      expires_in_days: number | null
    }) => {
      const { data } = await http.post<ApiResponse<ShareLink> & { url: string }>(
        `/commissions/${vars.commissionId}/share-links`,
        { label: vars.label, expires_in_days: vars.expires_in_days },
      )
      return { link: data.data, url: `${window.location.origin}${data.url}` }
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['commissions'] })
    },
  })
}

export function useRevokeShareLinkMutation() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (vars: { commissionId: string; linkId: string }) =>
      (
        await http.delete<ApiResponse<ShareLink>>(
          `/commissions/${vars.commissionId}/share-links/${vars.linkId}`,
        )
      ).data.data,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['commissions'] }),
  })
}

// Portal público: sem sessão nem workspace (cliente sem conta)
export function usePortalQuery(token: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => ['portal', toValue(token)]),
    queryFn: async () =>
      (
        await axios.get<ApiResponse<PortalView>>(`/api/v1/portal/${toValue(token)}`, {
          headers: { Accept: 'application/json' },
        })
      ).data.data,
    retry: false,
    refetchOnWindowFocus: true,
  })
}
