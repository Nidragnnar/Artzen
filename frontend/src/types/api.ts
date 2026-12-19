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

// Listas paginadas (Laravel)
export interface PageMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface Paginated<T> {
  data: T[]
  meta: PageMeta
}

// Operação (Fase 2)
export type ContactPlatform =
  | 'discord'
  | 'instagram'
  | 'x'
  | 'bluesky'
  | 'whatsapp'
  | 'telegram'
  | 'email'
  | 'vgen'
  | 'kofi'
  | 'fiverr'
  | 'other'

export type CommissionStatus =
  | 'inquiry'
  | 'quotation'
  | 'awaiting_payment'
  | 'accepted'
  | 'in_progress'
  | 'review'
  | 'completed'
  | 'delivered'
  | 'cancelled'

export type Priority = 'low' | 'normal' | 'high' | 'urgent'
export type TaskColumn = 'backlog' | 'todo' | 'in_progress' | 'review' | 'done'

export interface Client {
  id: string
  name: string
  email: string | null
  username: string | null
  contact_platform: ContactPlatform | null
  phone: string | null
  notes: string | null
  commissions_count?: number
  active_commissions_count?: number
  is_deleted: boolean
  created_at: string
  updated_at: string
}

export interface ClientOption {
  id: string
  name: string
}

export interface Money {
  amount: number // centavos
  currency: Currency
}

export interface CommissionReference {
  url: string
  label?: string | null
}

export interface Commission {
  id: string
  client?: { id: string; name: string; is_deleted: boolean }
  client_id: string
  title: string
  description: string | null
  category: string | null
  price: Money
  due_date: string | null // AAAA-MM-DD
  priority: Priority
  status: CommissionStatus
  allowed_transitions: CommissionStatus[]
  can_archive: boolean
  internal_notes: string | null
  references: CommissionReference[]
  is_overdue: boolean
  progress_percent?: number | null
  tasks_count?: number
  tasks_done_count?: number
  status_changed_at: string | null
  archived_at: string | null
  created_at: string
  updated_at: string
}

export interface CommissionUpdate {
  id: string
  type: 'note' | 'progress' | 'status_change'
  body: string | null
  progress_percent: number | null
  from_status: CommissionStatus | null
  to_status: CommissionStatus | null
  visible_to_client: boolean
  author?: { id: string; name: string } | null
  created_at: string
}

export interface Subtask {
  id: string
  title: string
  is_done: boolean
  position: number
}

export interface Task {
  id: string
  title: string
  description: string | null
  column: TaskColumn
  position: number
  priority: Priority
  due_date: string | null
  is_overdue: boolean
  completed_at: string | null
  commission?: {
    id: string
    title: string
    status: CommissionStatus
    client_name: string | null
  } | null
  commission_id: string | null
  subtasks_count?: number
  subtasks_done_count?: number
  subtasks?: Subtask[]
  created_at: string
  updated_at: string
}

export interface ActivityLog {
  id: string
  event: string
  subject_type: 'client' | 'commission' | 'task'
  subject_id: string
  properties: Record<string, unknown>
  actor?: { id: string; name: string } | null
  created_at: string
}

export interface Dashboard {
  today: string
  active_commissions: number
  new_inquiries: number
  overdue_commissions: number
  overdue_tasks: number
  open_tasks: number
  clients_count: number
  status_counts: Record<CommissionStatus, number>
  upcoming_deadlines: Commission[]
  recent_clients: Client[]
  recent_activity: ActivityLog[]
}
