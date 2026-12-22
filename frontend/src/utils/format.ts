import { currentLocale } from '@/i18n'

// Formatação de datas e valores no idioma da interface, no fuso informado
export function formatDate(
  iso: string,
  timeZone?: string,
  locale: string = currentLocale(),
): string {
  return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone }).format(new Date(iso))
}

// Data e hora curtas (histórico, atualizações)
export function formatDateTime(
  iso: string,
  timeZone?: string,
  locale: string = currentLocale(),
): string {
  return new Intl.DateTimeFormat(locale, {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone,
  }).format(new Date(iso))
}

// Prazos são datas puras (AAAA-MM-DD): formata sem conversão de fuso
export function formatDay(
  day: string,
  locale: string = currentLocale(),
  options?: Intl.DateTimeFormatOptions,
): string {
  return new Intl.DateTimeFormat(locale, {
    dateStyle: 'medium',
    timeZone: 'UTC',
    ...options,
  }).format(new Date(`${day}T12:00:00Z`))
}

// Prazo curto para cartões ("12 de jan.")
export function formatShortDay(day: string, locale: string = currentLocale()): string {
  return new Intl.DateTimeFormat(locale, {
    day: '2-digit',
    month: 'short',
    timeZone: 'UTC',
  }).format(new Date(`${day}T12:00:00Z`))
}

// Hoje no fuso do workspace, como AAAA-MM-DD
export function todayIn(timeZone: string): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone }).format(new Date())
}

// Valores ficam em centavos na API (ADR 0004)
export function formatMoney(
  cents: number,
  currency: string,
  locale: string = currentLocale(),
): string {
  return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(cents / 100)
}

// "1.234,56", "1234.56" ou "1234" → centavos; texto inválido ou negativo → null
export function parseMoney(input: string): number | null {
  // Aceita só o símbolo da moeda além dos números
  const clean = input.replace(/^\s*(R\$|US\$|\$)?/i, '').replace(/\s/g, '')
  if (clean === '') return 0
  if (!/^[\d.,]+$/.test(clean)) return null
  const lastSep = Math.max(clean.lastIndexOf(','), clean.lastIndexOf('.'))
  const hasDecimals = lastSep !== -1 && clean.length - lastSep - 1 <= 2
  const intPart = (hasDecimals ? clean.slice(0, lastSep) : clean).replace(/[.,]/g, '')
  const decPart = hasDecimals ? clean.slice(lastSep + 1).padEnd(2, '0') : '00'
  if (!/^\d*$/.test(intPart) || !/^\d{2}$/.test(decPart)) return null
  return Number(intPart || '0') * 100 + Number(decPart)
}

// Centavos → texto editável ("150,00"; em inglês, "150.00")
export function moneyInput(cents: number): string {
  const text = (cents / 100).toFixed(2)
  return currentLocale() === 'en' ? text : text.replace('.', ',')
}

// Lista de fusos horários aceitos pelo navegador (mesma base IANA do backend)
export function timeZones(): string[] {
  return typeof Intl.supportedValuesOf === 'function'
    ? Intl.supportedValuesOf('timeZone')
    : ['America/Sao_Paulo', 'UTC']
}
