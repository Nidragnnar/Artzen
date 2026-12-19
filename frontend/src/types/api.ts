// Contratos da API /api/v1 (espelham o backend; gerar via OpenAPI quando possível)

// Corpo padrão de erro devolvido pelo backend
export interface ApiErrorBody {
  message: string
  code: string
  errors?: Record<string, string[]>
}

export interface ApiResponse<T> {
  data: T
}

// Health
export type ServiceStatus = 'ok' | 'error'

export interface ServiceCheck {
  status: ServiceStatus
  latency_ms: number | null
}

export interface HealthReport {
  status: 'ok' | 'degraded'
  app: { name: string; version: string; environment: string }
  checked_at: string
  services: {
    database: ServiceCheck
    redis: ServiceCheck
    storage: ServiceCheck
  }
}

// Usuários e workspaces
export type Currency = 'BRL' | 'USD'
export type WorkspaceRole = 'owner' | 'admin' | 'member'

export interface User {
  id: string
  name: string
  email: string
  created_at: string
}

export interface Workspace {
  id: string
  name: string
  slug: string
  default_currency: Currency
  timezone: string
  role?: WorkspaceRole
  members_count?: number
  plan: { code: string; name: string }
  created_at: string
}

export interface SessionPayload {
  user: User
  workspaces: Workspace[]
}
