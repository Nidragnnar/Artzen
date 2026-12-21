import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { useWorkspaceKey } from '@/composables/useWorkspaceKey'
import { http } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import type {
  ApiResponse,
  InvitationPreview,
  Team,
  TeamInvitation,
  Workspace,
  WorkspacePermission,
  WorkspaceRole,
} from '@/types/api'

export interface InviteInput {
  email: string
  role: Exclude<WorkspaceRole, 'owner'>
  permissions: WorkspacePermission[]
}

export interface MemberInput {
  role?: Exclude<WorkspaceRole, 'owner'>
  permissions?: WorkspacePermission[]
}

export function useTeamQuery() {
  const ws = useWorkspaceKey()
  return useQuery({
    queryKey: computed(() => ['team', ws.value]),
    queryFn: async () => (await http.get<ApiResponse<Team>>('/team')).data.data,
  })
}

// Pessoas que podem ser responsáveis. Só faz sentido com mais de uma pessoa no estúdio.
export function useAssigneeOptions() {
  const team = useTeamQuery()
  const people = computed(() => team.data.value?.members ?? [])
  return { people, enabled: computed(() => people.value.length > 1) }
}

// Mudança na equipe muda também a contagem de vagas em Plano e uso
function useInvalidateTeam() {
  const queryClient = useQueryClient()
  return () =>
    Promise.all([
      queryClient.invalidateQueries({ queryKey: ['team'] }),
      queryClient.invalidateQueries({ queryKey: ['billing'] }),
    ])
}

export function useInviteMutation() {
  const invalidate = useInvalidateTeam()
  return useMutation({
    mutationFn: async (input: InviteInput) =>
      (await http.post<ApiResponse<TeamInvitation>>('/team/invitations', input)).data.data,
    onSuccess: () => invalidate(),
  })
}

export function useRevokeInvitationMutation() {
  const invalidate = useInvalidateTeam()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/team/invitations/${id}`)
    },
    onSuccess: () => invalidate(),
  })
}

export function useUpdateMemberMutation() {
  const invalidate = useInvalidateTeam()
  return useMutation({
    mutationFn: async ({ id, ...input }: MemberInput & { id: string }) => {
      await http.patch(`/team/members/${id}`, input)
    },
    onSuccess: () => invalidate(),
  })
}

export function useRemoveMemberMutation() {
  const invalidate = useInvalidateTeam()
  return useMutation({
    mutationFn: async (id: string) => {
      await http.delete(`/team/members/${id}`)
    },
    onSuccess: () => invalidate(),
  })
}

// Passar o estúdio: o papel de quem transfere muda (dono → administrador)
export function useTransferMutation() {
  const session = useSessionStore()
  const invalidate = useInvalidateTeam()
  return useMutation({
    mutationFn: async ({ id, password }: { id: string; password: string }) => {
      await http.post(`/team/members/${id}/transfer`, { password })
    },
    onSuccess: async () => {
      await session.refresh()
      await invalidate()
    },
  })
}

// Sair da equipe: o workspace some da lista e o app passa para outro
export function useLeaveMutation() {
  const session = useSessionStore()
  return useMutation({
    mutationFn: async () => {
      await http.post('/team/leave')
    },
    onSuccess: async () => {
      await session.refresh()
    },
  })
}

export function useInvitationQuery(token: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => ['invitation', toValue(token)]),
    queryFn: async () =>
      (await http.get<ApiResponse<InvitationPreview>>(`/invitations/${toValue(token)}`)).data.data,
    retry: false,
  })
}

export function useAcceptInvitationMutation() {
  const session = useSessionStore()
  return useMutation({
    mutationFn: async (token: string) =>
      (await http.post<ApiResponse<Workspace>>(`/invitations/${token}/accept`)).data.data,
    onSuccess: (workspace) => session.addWorkspace(workspace),
  })
}
