import axios, { AxiosError } from 'axios'
import type { ApiErrorBody } from '@/types/api'

// Erro normalizado: toda falha da API chega às telas neste formato
export class ApiError extends Error {
  readonly status: number
  readonly code: string
  readonly errors: Record<string, string[]>

  constructor(status: number, body: Partial<ApiErrorBody>) {
    super(body.message || 'Erro inesperado.')
    this.name = 'ApiError'
    this.status = status
    this.code = body.code || (status === 0 ? 'network_error' : 'unknown_error')
    this.errors = body.errors || {}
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

http.interceptors.response.use(
  (response) => response,
  (error: unknown) => Promise.reject(toApiError(error)),
)
