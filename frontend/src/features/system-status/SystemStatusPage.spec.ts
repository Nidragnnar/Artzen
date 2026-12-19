import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import type { HealthReport } from '@/types/api'
import SystemStatusPage from './SystemStatusPage.vue'
import { ApiError, http } from '@/services/http'

const report: HealthReport = {
  status: 'degraded',
  app: { name: 'ArtistHub', version: '0.1.0', environment: 'local' },
  checked_at: '2026-12-19T12:00:00Z',
  services: {
    database: { status: 'ok', latency_ms: 3 },
    redis: { status: 'ok', latency_ms: 1 },
    storage: { status: 'error', latency_ms: null },
  },
}

function mountPage() {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return mount(SystemStatusPage, {
    global: { plugins: [createPinia(), i18n, [VueQueryPlugin, { queryClient }]] },
  })
}

describe('SystemStatusPage', () => {
  afterEach(() => vi.restoreAllMocks())

  it('mostra o estado de cada serviço vindo da API', async () => {
    vi.spyOn(http, 'get').mockResolvedValue({ data: { data: report } })
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.get('[data-testid="status-database"]').text()).toBe('Operando')
    expect(wrapper.get('[data-testid="status-redis"]').text()).toBe('Operando')
    expect(wrapper.get('[data-testid="status-storage"]').text()).toBe('Falhou')
    expect(wrapper.text()).toContain('3 ms')
  })

  it('mostra aviso quando a API não responde', async () => {
    vi.spyOn(http, 'get').mockRejectedValue(
      new ApiError(0, { message: 'Sem conexão com o servidor.' }),
    )
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toContain('Sem conexão com o servidor.')
  })
})
