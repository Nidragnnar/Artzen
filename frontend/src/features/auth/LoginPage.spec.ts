import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { i18n } from '@/i18n'
import { authApi } from '@/services/auth'
import { ApiError } from '@/services/http'
import LoginPage from './LoginPage.vue'

function setup() {
  const pinia = createPinia()
  setActivePinia(pinia)
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'overview', component: { template: '<div>início</div>' } },
      { path: '/login', name: 'login', component: LoginPage },
      { path: '/register', name: 'register', component: { template: '<div />' } },
      { path: '/forgot-password', name: 'forgot-password', component: { template: '<div />' } },
    ],
  })
  return { pinia, router }
}

describe('LoginPage', () => {
  beforeEach(() => localStorage.clear())
  afterEach(() => vi.restoreAllMocks())

  it('valida os campos antes de chamar a API', async () => {
    const login = vi.spyOn(authApi, 'login')
    const { pinia, router } = setup()
    await router.push('/login')
    const wrapper = mount(LoginPage, { global: { plugins: [pinia, router, i18n] } })

    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(login).not.toHaveBeenCalled()
    expect(wrapper.findAll('[role="alert"]').map((e) => e.text())).toEqual([
      'Preencha este campo.',
      'Preencha este campo.',
    ])
  })

  it('mostra a mensagem do servidor quando a senha está errada', async () => {
    vi.spyOn(authApi, 'login').mockRejectedValue(
      new ApiError(422, {
        code: 'validation_failed',
        errors: { email: ['E-mail ou senha incorretos.'] },
      }),
    )
    const { pinia, router } = setup()
    await router.push('/login')
    const wrapper = mount(LoginPage, { global: { plugins: [pinia, router, i18n] } })

    await wrapper.find('#email').setValue('ana@exemplo.com')
    await wrapper.find('#password').setValue('errada-123')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(wrapper.find('#email-error').text()).toBe('E-mail ou senha incorretos.')
  })

  it('entra e vai para o destino guardado', async () => {
    vi.spyOn(authApi, 'login').mockResolvedValue({
      user: {
        id: 'u1',
        name: 'Ana Souza',
        email: 'ana@exemplo.com',
        email_verified: true,
        pending_email: null,
        created_at: '',
      },
      workspaces: [],
    })
    const { pinia, router } = setup()
    await router.push('/login?redirect=/register')
    const wrapper = mount(LoginPage, { global: { plugins: [pinia, router, i18n] } })

    await wrapper.find('#email').setValue('ana@exemplo.com')
    await wrapper.find('#password').setValue('senha-forte-1')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(router.currentRoute.value.fullPath).toBe('/register')
  })
})
