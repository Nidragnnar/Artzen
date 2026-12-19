import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authApi, type LoginInput, type RegisterInput } from '@/services/auth'
import { ApiError, setUnauthorizedHandler, setWorkspaceIdResolver } from '@/services/http'
import { queryClient } from '@/services/query-client'
import type { SessionPayload, User, Workspace } from '@/types/api'

const WORKSPACE_KEY = 'artisthub.workspace'

type SessionStatus = 'unknown' | 'authenticated' | 'guest'

// Sessão do usuário: quem está logado, seus workspaces e qual está ativo
export const useSessionStore = defineStore('session', () => {
  const status = ref<SessionStatus>('unknown')
  // Saída pedida pelo usuário (não é sessão expirada)
  const loggingOut = ref(false)
  const user = ref<User | null>(null)
  const workspaces = ref<Workspace[]>([])
  const currentWorkspaceId = ref<string | null>(localStorage.getItem(WORKSPACE_KEY))

  const isAuthenticated = computed(() => status.value === 'authenticated')

  const currentWorkspace = computed<Workspace | null>(
    () =>
      workspaces.value.find((w) => w.id === currentWorkspaceId.value) ??
      workspaces.value[0] ??
      null,
  )

  setWorkspaceIdResolver(() => currentWorkspace.value?.id ?? null)

  function apply(payload: SessionPayload) {
    user.value = payload.user
    workspaces.value = payload.workspaces
    status.value = 'authenticated'
    // Workspace salvo que o usuário não tem mais: volta ao primeiro
    if (!payload.workspaces.some((w) => w.id === currentWorkspaceId.value)) {
      selectWorkspace(payload.workspaces[0]?.id ?? null)
    }
  }

  function clear() {
    user.value = null
    workspaces.value = []
    status.value = 'guest'
    queryClient.clear()
  }

  let pending: Promise<void> | null = null

  // Descobre se já existe sessão (cookie); chamado uma vez pelo roteador
  function init(): Promise<void> {
    if (status.value !== 'unknown') return Promise.resolve()
    pending ??= authApi
      .me()
      .then(apply)
      .catch((error: unknown) => {
        if (error instanceof ApiError && error.status === 401) {
          clear()
          return
        }
        status.value = 'unknown'
        throw error
      })
      .finally(() => {
        pending = null
      })
    return pending
  }

  async function login(input: LoginInput) {
    apply(await authApi.login(input))
  }

  async function register(input: RegisterInput) {
    apply(await authApi.register(input))
  }

  async function logout() {
    loggingOut.value = true
    try {
      await authApi.logout()
    } finally {
      clear()
      loggingOut.value = false
    }
  }

  function selectWorkspace(id: string | null) {
    currentWorkspaceId.value = id
    if (id) localStorage.setItem(WORKSPACE_KEY, id)
    else localStorage.removeItem(WORKSPACE_KEY)
    // Dados de outro workspace não podem aparecer neste
    queryClient.removeQueries({ predicate: (q) => q.queryKey[0] !== 'system' })
  }

  // Atualiza a lista após editar o workspace (nome na sidebar, etc.)
  function updateWorkspace(workspace: Workspace) {
    workspaces.value = workspaces.value.map((w) =>
      w.id === workspace.id ? { ...w, ...workspace } : w,
    )
  }

  // Sessão expirou no servidor: volta a ser visitante
  setUnauthorizedHandler(() => {
    if (status.value === 'authenticated') clear()
  })

  return {
    status,
    loggingOut,
    user,
    workspaces,
    currentWorkspace,
    isAuthenticated,
    init,
    login,
    register,
    logout,
    selectWorkspace,
    updateWorkspace,
  }
})
