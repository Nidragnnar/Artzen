import { currentLocale } from '@/i18n'
import axios, { AxiosError, type InternalAxiosRequestConfig } from 'axios'
import type { ApiErrorBody } from '@/types/api'

// Erro normalizado: toda falha da API chega às telas neste formato
export class ApiError extends Error {
  readonly status: number
  readonly code: string
  readonly errors: Record<string, string[]>
  readonly plan: ApiErrorBody['plan'] | null

  constructor(status: number, body: Partial<ApiErrorBody>) {
    super(body.message || 'Erro inesperado.')
    this.name = 'ApiError'
    this.status = status
    this.code = body.code || (status === 0 ? 'network_error' : 'unknown_error')
    this.errors = body.errors || {}
    this.plan = body.plan ?? null
  }

  // Ação barrada pelo plano (limite ou recurso do Pro)
  get isPlanLimit(): boolean {
    return this.code === 'plan_limit' || this.code === 'plan_feature'
  }
}

export function toApiError(error: unknown): ApiError {
  if (error instanceof ApiError) return error
  if (error instanceof AxiosError) {
    if (!error.response) {
      return new ApiError(0, { message: 'Sem conexão com o servidor.', code: 'network_error' })
    }
    const body = (error.response.data ?? {}) as Partial<ApiErrorBody>
    return new ApiError(error.response.status, body)
  }
  return new ApiError(0, { message: 'Erro inesperado.' })
}

// Cliente único: mesma origem, cookies de sessão e CSRF do Sanctum
export const http = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

// Busca o cookie XSRF-TOKEN antes de login/cadastro
export async function ensureCsrfCookie() {
  await axios.get('/sanctum/csrf-cookie', { withCredentials: true })
}

// Ganchos definidos pela sessão (evita dependência circular com o store)
let workspaceIdResolver: () => string | null = () => null
let unauthorizedHandler: (error: ApiError) => void = () => {}
let planLimitHandler: (error: ApiError) => void = () => {}

export function setWorkspaceIdResolver(resolver: () => string | null) {
  workspaceIdResolver = resolver
}

export function setUnauthorizedHandler(handler: (error: ApiError) => void) {
  unauthorizedHandler = handler
}

export function setPlanLimitHandler(handler: (error: ApiError) => void) {
  planLimitHandler = handler
}

// Acesso mudou no servidor (removido da equipe ou permissões alteradas): a sessão se atualiza
let accessChangedHandler: (error: ApiError) => void = () => {}

export function setAccessChangedHandler(handler: (error: ApiError) => void) {
  accessChangedHandler = handler
}

// Workspace ativo vai no cabeçalho; o backend confere se o usuário é membro
http.interceptors.request.use((config) => {
  const workspaceId = workspaceIdResolver()
  if (workspaceId) config.headers.set('X-Workspace-Id', workspaceId)
  // Mensagens do servidor no idioma da interface (ADR 0019)
  config.headers.set('X-Locale', currentLocale())
  return config
})

type RetriableConfig = InternalAxiosRequestConfig & { _csrfRetried?: boolean }

http.interceptors.response.use(
  (response) => response,
  async (error: unknown) => {
    const apiError = toApiError(error)

    // CSRF expirado (419): renova o cookie e repete a requisição uma vez
    if (apiError.status === 419 && error instanceof AxiosError && error.config) {
      const config = error.config as RetriableConfig
      if (!config._csrfRetried) {
        config._csrfRetried = true
        await ensureCsrfCookie()
        return http.request(config)
      }
    }

    if (apiError.status === 401) unauthorizedHandler(apiError)
    if (apiError.isPlanLimit) planLimitHandler(apiError)
    if (apiError.code === 'workspace_unavailable' || apiError.code === 'forbidden')
      accessChangedHandler(apiError)

    return Promise.reject(apiError)
  },
)
