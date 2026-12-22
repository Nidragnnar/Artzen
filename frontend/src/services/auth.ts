import { ensureCsrfCookie, http } from '@/services/http'
import type { ApiResponse, SessionPayload } from '@/types/api'

export interface LoginInput {
  email: string
  password: string
  remember: boolean
}

export interface RegisterInput {
  name: string
  email: string
  password: string
  password_confirmation: string
  workspace_name?: string
  // Aceite dos termos de uso e da política de privacidade
  accept_terms: boolean
}

export const authApi = {
  async me(): Promise<SessionPayload> {
    const response = await http.get<ApiResponse<SessionPayload>>('/auth/me')
    return response.data.data
  },

  async login(input: LoginInput): Promise<SessionPayload> {
    await ensureCsrfCookie()
    const response = await http.post<ApiResponse<SessionPayload>>('/auth/login', input)
    return response.data.data
  },

  async register(input: RegisterInput): Promise<SessionPayload> {
    await ensureCsrfCookie()
    const response = await http.post<ApiResponse<SessionPayload>>('/auth/register', input)
    return response.data.data
  },

  async logout(): Promise<void> {
    await http.post('/auth/logout')
  },
}
