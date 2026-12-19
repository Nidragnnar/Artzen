// Contratos da API /api/v1 (espelham o backend; gerar via OpenAPI quando possível)

// Corpo padrão de erro devolvido pelo backend
export interface ApiErrorBody {
  message: string
  code: string
  errors?: Record<string, string[]>
}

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

export interface ApiResponse<T> {
  data: T
}
