import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { useSessionStore } from '@/stores/session'
import type { Workspace } from '@/types/api'
import { usePermissions } from './usePermissions'

const ws = (over: Partial<Workspace>): Workspace => ({
  id: 'w1',
  name: 'Estúdio',
  slug: 'estudio',
  default_currency: 'BRL',
  timezone: 'America/Sao_Paulo',
  plan: { code: 'studio', name: 'Studio' },
  created_at: '2026-12-20T00:00:00Z',
  ...over,
})

describe('usePermissions', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('integrante só tem as permissões liberadas', () => {
    useSessionStore().workspaces = [ws({ role: 'member', permissions: ['finance'] })]
    const p = usePermissions()
    expect(p.canFinance.value).toBe(true)
    expect(p.canDelete.value).toBe(false)
    expect(p.canPortfolio.value).toBe(false)
    expect(p.canManage.value).toBe(false)
  })

  it('administrador gerencia e recebe todas do servidor', () => {
    useSessionStore().workspaces = [
      ws({ role: 'admin', permissions: ['finance', 'portfolio', 'delete'] }),
    ]
    const p = usePermissions()
    expect(p.canManage.value).toBe(true)
    expect(p.canDelete.value).toBe(true)
  })

  it('sem workspace carregado, nada é liberado', () => {
    expect(usePermissions().canFinance.value).toBe(false)
  })
})
