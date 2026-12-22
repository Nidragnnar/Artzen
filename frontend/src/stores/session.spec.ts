import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { authApi } from '@/services/auth'
import { ApiError, http } from '@/services/http'
import type { SessionPayload, Workspace } from '@/types/api'
import { useSessionStore } from './session'

function workspace(id: string, name: string): Workspace {
  return {
    id,
    name,
    slug: name.toLowerCase(),
    default_currency: 'BRL',
    timezone: 'America/Sao_Paulo',
    role: 'owner',
    plan: { code: 'free', name: 'Free' },
    created_at: '2026-12-19T12:00:00Z',
  }
}

const payload: SessionPayload = {
  user: {
    id: 'u1',
    name: 'Ana Souza',
    email: 'ana@exemplo.com',
    email_verified: true,
    pending_email: null,
    created_at: '2026-12-19T12:00:00Z',
  },
  workspaces: [workspace('w1', 'Estúdio A'), workspace('w2', 'Estúdio B')],
}

describe('sessão', () => {
  beforeEach(() => {
    localStorage.clear()
    setActivePinia(createPinia())
  })
  afterEach(() => vi.restoreAllMocks())

  it('entra e ativa o primeiro workspace', async () => {
    vi.spyOn(authApi, 'login').mockResolvedValue(payload)
    const session = useSessionStore()

    await session.login({ email: 'ana@exemplo.com', password: 'x', remember: false })

    expect(session.isAuthenticated).toBe(true)
    expect(session.currentWorkspace?.id).toBe('w1')
    expect(localStorage.getItem('artzen.workspace')).toBe('w1')
  })

  it('envia o workspace ativo no cabeçalho das requisições', async () => {
    vi.spyOn(authApi, 'login').mockResolvedValue(payload)
    const session = useSessionStore()
    await session.login({ email: 'ana@exemplo.com', password: 'x', remember: false })
    session.selectWorkspace('w2')

    const adapter = vi.fn().mockResolvedValue({ data: {}, status: 200, headers: {}, config: {} })
    await http.get('/qualquer', { adapter })

    expect(adapter.mock.calls[0]![0].headers.get('X-Workspace-Id')).toBe('w2')
  })

  it('descarta workspace salvo que o usuário não tem mais', async () => {
    localStorage.setItem('artzen.workspace', 'w-antigo')
    vi.spyOn(authApi, 'me').mockResolvedValue(payload)
    const session = useSessionStore()

    await session.init()

    expect(session.currentWorkspace?.id).toBe('w1')
  })

  it('vira visitante quando não há sessão (401)', async () => {
    vi.spyOn(authApi, 'me').mockRejectedValue(new ApiError(401, { code: 'unauthenticated' }))
    const session = useSessionStore()

    await session.init()

    expect(session.status).toBe('guest')
  })

  it('limpa tudo ao sair, mesmo se a API falhar', async () => {
    vi.spyOn(authApi, 'login').mockResolvedValue(payload)
    vi.spyOn(authApi, 'logout').mockRejectedValue(new ApiError(0, {}))
    const session = useSessionStore()
    await session.login({ email: 'ana@exemplo.com', password: 'x', remember: false })

    await expect(session.logout()).rejects.toBeInstanceOf(ApiError)

    expect(session.user).toBeNull()
    expect(session.workspaces).toEqual([])
    expect(session.status).toBe('guest')
  })
})
