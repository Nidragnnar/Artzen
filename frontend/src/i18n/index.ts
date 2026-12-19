import { createI18n } from 'vue-i18n'
import ptBR from './locales/pt-BR'

// Estrutura pronta para outros idiomas: basta adicionar o arquivo em locales/
export type MessageSchema = typeof ptBR

export const i18n = createI18n<[MessageSchema], 'pt-BR'>({
  legacy: false,
  locale: 'pt-BR',
  fallbackLocale: 'pt-BR',
  messages: { 'pt-BR': ptBR },
})
