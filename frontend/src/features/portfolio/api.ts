import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { http } from '@/services/http'
import type {
  ApiResponse,
  PortfolioItem,
  PortfolioProfile,
  PortfolioProfileResponse,
  SocialLink,
} from '@/types/api'

export interface ProfileInput {
  slug: string
  display_name: string
  bio: string | null
  avatar_file_id: string | null
  banner_file_id: string | null
  social_links: SocialLink[]
  is_published: boolean
}

export interface ItemInput {
  title: string
  description: string | null
  category: string | null
  is_featured: boolean
  is_public: boolean
  cover_file_id: string
  image_ids: string[]
  tags: string[]
}

export function usePortfolioQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['portfolio', ws.value, 'profile']),
    queryFn: async () => (await http.get<PortfolioProfileResponse>('/portfolio')).data,
    // Links de prévia das imagens expiram: renova antes
    refetchInterval: 20 * 60_000,
  })
}

export function usePortfolioItemsQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['portfolio', ws.value, 'items']),
    queryFn: async () =>
      (await http.get<ApiResponse<PortfolioItem[]>>('/portfolio/items')).data.data,
    refetchInterval: 20 * 60_000,
  })
}

function useInvalidatePortfolio() {
  const queryClient = useQueryClient()
  return () => queryClient.invalidateQueries({ queryKey: ['portfolio'] })
}

export function useSaveProfileMutation() {
  const invalidate = useInvalidatePortfolio()
  return useMutation({
    mutationFn: async (input: ProfileInput) =>
      (await http.put<ApiResponse<PortfolioProfile>>('/portfolio', input)).data.data,
    onSuccess: invalidate,
  })
}

export function useSaveItemMutation() {
  const invalidate = useInvalidatePortfolio()
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: ItemInput }) =>
      id
        ? (await http.patch<ApiResponse<PortfolioItem>>(`/portfolio/items/${id}`, input)).data.data
        : (await http.post<ApiResponse<PortfolioItem>>('/portfolio/items', input)).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteItemMutation() {
  const invalidate = useInvalidatePortfolio()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/portfolio/items/${id}`)
    },
    onSuccess: invalidate,
  })
}

export function useReorderItemsMutation() {
  const invalidate = useInvalidatePortfolio()
  return useMutation({
    mutationFn: async (ids: string[]) => {
      await http.post('/portfolio/items/reorder', { ids })
    },
    onSuccess: invalidate,
  })
}

// Mesma regra do backend: minúsculas, números e hífens
export function normalizeSlug(value: string): string {
  return value
    .trim()
    .replace(/^@+/, '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9-]+/g, '-')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
    .slice(0, 30)
}

// Move o item uma posição (setas de ordenação, acessíveis pelo teclado)
export function moveItem<T>(list: T[], index: number, delta: -1 | 1): T[] {
  const target = index + delta
  if (target < 0 || target >= list.length) return list
  const copy = [...list]
  ;[copy[index], copy[target]] = [copy[target]!, copy[index]!]
  return copy
}
