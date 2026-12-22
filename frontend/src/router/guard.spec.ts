import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { RouteLocationNormalized } from 'vue-router'
import { authApi } from '@/services/auth'
import { ApiError } from '@/services/http'
import { authGuard, router, safeRedirect } from './index'

function to(path: string): RouteLocationNormalized {
  return router.resolve(path) as unknown as RouteLocationNormalized
}

const payload = {
  user: {
    id: 'u1',
    name: 'Ana',
    email: 'ana@exemplo.com',
    email_verified: true,
    pending_email: null,
    created_at: '',
  },
  workspaces: [],
}

describe('proteção de rotas', () => {
  beforeEach(() => setActivePinia(createPinia()))
  afterEach(() => vi.restoreAllMocks())

  it('manda o visitante para o login guardando o destino', async () => {
    vi.spyOn(authApi, 'me').mockRejectedValue(new ApiError(401, {}))
    expect(await authGuard(to('/settings'))).toEqual({
      name: 'login',
      query: { redirect: '/settings' },
    })
  })

  it('deixa o usuário logado entrar na área protegida', async () => {
    vi.spyOn(authApi, 'me').mockResolvedValue(payload)
    expect(await authGuard(to('/settings'))).toBe(true)
  })

  it('tira o usuário logado da tela de login', async () => {
    vi.spyOn(authApi, 'me').mockResolvedValue(payload)
    expect(await authGuard(to('/login?redirect=/settings'))).toBe('/settings')
  })

  it('leva à tela de status quando a API está fora do ar', async () => {
    vi.spyOn(authApi, 'me').mockRejectedValue(new ApiError(0, { code: 'network_error' }))
    expect(await authGuard(to('/'))).toEqual({ name: 'system-status' })
  })

  it('a página de status é pública e não consulta a sessão', async () => {
    const me = vi.spyOn(authApi, 'me')
    expect(await authGuard(to('/status'))).toBe(true)
    expect(me).not.toHaveBeenCalled()
  })
})

describe('safeRedirect', () => {
  it.each([
    ['/settings', '/settings'],
    ['//site-malicioso.com', '/'],
    ['https://site-malicioso.com', '/'],
    [undefined, '/'],
    [['/a', '/b'], '/'],
  ])('%s → %s', (value, expected) => {
    expect(safeRedirect(value)).toBe(expected)
  })
})
