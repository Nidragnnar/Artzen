import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import { usePreferencesStore } from './preferences'

describe('preferências', () => {
  beforeEach(() => {
    localStorage.clear()
    document.documentElement.className = ''
    setActivePinia(createPinia())
  })

  it('começa no tema escuro', () => {
    const store = usePreferencesStore()
    expect(store.theme).toBe('dark')
    expect(document.documentElement.classList.contains('dark')).toBe(true)
  })

  it('alterna para o claro e salva a escolha', async () => {
    const store = usePreferencesStore()
    store.toggleTheme()
    await nextTick()
    expect(document.documentElement.classList.contains('dark')).toBe(false)
    expect(localStorage.getItem('artisthub.theme')).toBe('light')
  })

  it('restaura o tema salvo', () => {
    localStorage.setItem('artisthub.theme', 'light')
    expect(usePreferencesStore().theme).toBe('light')
  })
})
