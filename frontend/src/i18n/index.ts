import type { Ref } from 'vue'
import { createI18n } from 'vue-i18n'
import en from './locales/en'
import ptBR from './locales/pt-BR'

// Idiomas da interface (ADR 0019): pt-BR é o padrão; a escolha fica neste aparelho
export type MessageSchema = typeof ptBR
export type Locale = 'pt-BR' | 'en'
export const LOCALES: Locale[] = ['pt-BR', 'en']

const STORAGE_KEY = 'artzen.locale'

function readLocale(): Locale {
  const saved = typeof localStorage !== 'undefined' ? localStorage.getItem(STORAGE_KEY) : null
  return saved === 'en' ? 'en' : 'pt-BR'
}

export const i18n = createI18n<[MessageSchema], Locale>({
  legacy: false,
  locale: readLocale(),
  fallbackLocale: 'pt-BR',
  messages: { 'pt-BR': ptBR, en },
})

// Modo Composition (legacy: false): o idioma global é uma ref
export const localeRef = i18n.global.locale as unknown as Ref<Locale>

// Idioma atual, para Intl (datas, valores) e para o cabeçalho X-Locale da API
export function currentLocale(): Locale {
  return localeRef.value
}

export function setLocale(locale: Locale) {
  localeRef.value = locale
  localStorage.setItem(STORAGE_KEY, locale)
  document.documentElement.lang = locale
}

if (typeof document !== 'undefined') document.documentElement.lang = currentLocale()
