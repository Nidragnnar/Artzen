// Contratos da API /api/v1 (espelham o backend; gerar via OpenAPI quando possível)

// Corpo padrão de erro devolvido pelo backend
export interface ApiErrorBody {
  message: string
  code: string
  errors?: Record<string, string[]>
  // Só em plan_limit / plan_feature: qual limite ou recurso barrou a ação
  plan?: { key: string; limit: number | null }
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
  // E-mail confirmado pelo link; troca pendente aguardando confirmação
  email_verified: boolean
  pending_email: string | null
  created_at: string
}

export interface Workspace {
  id: string
  name: string
  slug: string
  default_currency: Currency
  timezone: string
  role?: WorkspaceRole
  // Permissões efetivas do usuário neste workspace (dono e administrador têm todas)
  permissions?: WorkspacePermission[]
  members_count?: number
  plan: { code: string; name: string }
  created_at: string
}

export type WorkspacePermission = 'finance' | 'portfolio' | 'delete'

export interface PersonRef {
  id: string
  name: string
}

export interface TeamMember {
  id: string
  name: string
  email: string
  role: WorkspaceRole
  permissions: WorkspacePermission[]
  joined_at: string | null
  is_me: boolean
}

export interface TeamInvitation {
  id: string
  email: string
  role: Exclude<WorkspaceRole, 'owner'>
  permissions: WorkspacePermission[]
  invited_by: string | null
  expires_at: string
  created_at: string
  // Só na resposta de criação: link completo e se o e-mail saiu
  url?: string
  email_sent?: boolean
}

export interface Team {
  members: TeamMember[]
  invitations: TeamInvitation[]
  can_manage: boolean
  my_role: WorkspaceRole
  feature: boolean
  limit: number | null
}

export interface InvitationPreview {
  workspace: string
  invited_by: string | null
  email: string
  role: Exclude<WorkspaceRole, 'owner'>
  expires_at: string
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
  // Responsável (alguém da equipe); null = ninguém
  assignee_id: string | null
  assignee?: PersonRef | null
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
  delivery_info: string | null
  references: CommissionReference[]
  is_overdue: boolean
  progress_percent?: number | null
  payment?: CommissionPayment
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
  assignee_id: string | null
  assignee?: PersonRef | null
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

// Situação de pagamento, calculada das receitas ligadas (centavos)
export type PaymentStatus = 'unpaid' | 'partial' | 'paid'

export interface CommissionPayment {
  paid: number
  pending: number
  remaining: number
  status: PaymentStatus | null
}

export type TransactionType = 'income' | 'expense'
export type TransactionStatus = 'pending' | 'paid' | 'cancelled'

export interface Transaction {
  id: string
  type: TransactionType
  status: TransactionStatus
  description: string
  amount: Money
  occurred_on: string // AAAA-MM-DD
  category: string | null
  notes: string | null
  commission_id: string | null
  client_id: string | null
  commission?: { id: string; title: string } | null
  client?: { id: string; name: string } | null
  created_at: string
  updated_at: string
}

export interface FinanceTotals {
  income_paid: number
  income_pending: number
  expense_paid: number
  expense_pending: number
  profit: number
}

export interface FinanceReport {
  period: 'month' | 'year'
  from: string
  to: string
  summary: Partial<Record<Currency, FinanceTotals>>
  receivable: Partial<Record<Currency, number>>
  months:
    | { month: number; totals: Partial<Record<Currency, { income: number; expense: number }>> }[]
    | null
}

export interface StoredFile {
  id: string
  name: string
  extension: string
  mime: string
  size: number
  width: number | null
  height: number | null
  is_image: boolean
  commission_id: string | null
  client_id: string | null
  client_visible: boolean
  commission?: { id: string; title: string } | null
  client?: { id: string; name: string } | null
  tags?: string[]
  uploaded_by?: string | null
  preview_url: string | null
  // Miniatura WebP para listas; o servidor entrega o original se ela ainda não existir
  thumb_url: string | null
  download_url: string
  created_at: string
}

export interface FilesPage extends Paginated<StoredFile> {
  usage: { bytes: number; files: number }
  limits: { max_upload_mb: number; extensions: string[] }
}

export interface DashboardMonth {
  month: string // AAAA-MM
  income: Partial<Record<Currency, number>>
  commissions_created: number
  tasks_done: number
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
  // null para quem não tem a permissão de financeiro
  finance_month: Partial<Record<Currency, FinanceTotals>> | null
  receivable: Partial<Record<Currency, number>> | null
  monthly: DashboardMonth[]
}

// Portfólio público (/@slug)
export interface SocialLink {
  label: string
  url: string
}

export interface PortfolioProfile {
  id: string
  slug: string
  display_name: string
  bio: string | null
  avatar_file_id: string | null
  banner_file_id: string | null
  avatar?: StoredFile | null
  banner?: StoredFile | null
  social_links: SocialLink[]
  is_published: boolean
  public_url: string
  updated_at: string | null
}

export interface PortfolioProfileResponse {
  data: PortfolioProfile | null
  suggested_slug: string | null
}

export interface PortfolioItem {
  id: string
  title: string
  description: string | null
  category: string | null
  is_featured: boolean
  is_public: boolean
  position: number
  cover_file_id: string | null
  cover?: StoredFile | null
  images: StoredFile[]
  tags: string[]
  created_at: string
}

// Links de acompanhamento (o token só vem na criação, em `url`)
export interface ShareLink {
  id: string
  label: string | null
  active: boolean
  expires_at: string | null
  revoked_at: string | null
  last_accessed_at: string | null
  access_count: number
  created_at: string
}

// Portal do cliente: só o que o artista liberou
export interface PortalFile {
  id: string
  name: string
  size: number
  is_image: boolean
  width: number | null
  height: number | null
  preview_url: string | null
  // Miniatura WebP para listas; o servidor entrega o original se ela ainda não existir
  thumb_url: string | null
  download_url: string
  created_at: string
}

export interface PortalView {
  artist: { name: string; portfolio_url: string | null }
  commission: {
    title: string
    status: CommissionStatus
    due_date: string | null
    progress_percent: number | null
    delivery_info: string | null
    updated_at: string | null
  }
  updates: Array<{
    id: string
    type: CommissionUpdate['type']
    body: string | null
    progress_percent: number | null
    from_status: CommissionStatus | null
    to_status: CommissionStatus | null
    created_at: string
  }>
  files: PortalFile[]
  link: { expires_at: string | null }
}

// Planos e assinatura (Fase 5)
export type PlanCode = 'free' | 'pro' | 'studio'
export type PlanFeature = 'client_portal' | 'finance_annual' | 'portfolio_custom' | 'team'
export type LimitKey =
  'active_commissions' | 'clients' | 'storage_mb' | 'portfolio_items' | 'members'

export interface Plan {
  code: PlanCode
  name: string
  price: { amount: number; currency: Currency }
  available: boolean
  limits: Record<LimitKey, number | null>
  features: PlanFeature[]
  // Texto pronto do servidor, gerado dos limites configurados
  highlights: string[]
}

export interface Billing {
  plan: Plan
  subscription: {
    id: string
    plan: PlanCode
    status: 'trialing' | 'active'
    provider: 'trial' | 'manual' | 'stripe'
    started_at: string
    current_period_end: string | null
    cancel_at_period_end: boolean
    // Cartão recusado: o Stripe segue tentando e o plano ainda vale
    payment_failed?: boolean
  } | null
  // Pagamento online: planos que dá para assinar com cartão e se há portal do Stripe
  stripe: { plans: PlanCode[]; portal: boolean }
  // Armazenamento em bytes; o resto em unidades
  usage: Record<LimitKey, number>
  trial: { available: boolean; days: number; plan: PlanCode }
  contact: string | null
  can_manage: boolean
}

export type OnboardingStepKey = 'client' | 'commission' | 'payment' | 'file' | 'portfolio'

export interface Onboarding {
  dismissed: boolean
  completed: boolean
  steps: { key: OnboardingStepKey; done: boolean }[]
}

// Conta (LGPD): exportação e exclusão
export type DataExportStatus = 'pending' | 'ready' | 'failed' | 'expired'

export interface DataExport {
  id: string
  status: DataExportStatus
  size_bytes: number | null
  created_at: string
  completed_at: string | null
  expires_at: string | null
}

export interface AccountDeletion {
  // Estúdios de que a pessoa é dona (apagados junto)
  workspaces: string[]
  // Estúdios com outros integrantes: impedem a exclusão
  blockers: { id: string; name: string; members: number }[]
}

// Visão consolidada de todos os estúdios da pessoa
export interface StudioSummary {
  id: string
  name: string
  role: WorkspaceRole
  plan: string
  members: number
  active_commissions: number
  overdue_commissions: number
  open_tasks: number
  overdue_tasks: number
  my_commissions: number
  my_tasks: number
  // null: a pessoa não vê o financeiro deste estúdio
  received_month: Record<string, number> | null
}

export interface StudioDeadline {
  type: 'commission' | 'task'
  id: string
  title: string
  due_date: string
  is_overdue: boolean
  status?: CommissionStatus
  column?: TaskColumn
  client_name?: string | null
  assignee: PersonRef | null
  workspace: { id: string; name: string }
}

export interface StudiosOverview {
  studios: StudioSummary[]
  totals: {
    active_commissions: number
    overdue_commissions: number
    open_tasks: number
    my_tasks: number
    received_month: Record<string, number>
  }
  deadlines: StudioDeadline[]
  days_ahead: number
}
