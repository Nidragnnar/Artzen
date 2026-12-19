// Formatação de datas para a interface (pt-BR, no fuso informado)
export function formatDate(iso: string, timeZone?: string, locale = 'pt-BR'): string {
  return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone }).format(new Date(iso))
}

// Lista de fusos horários aceitos pelo navegador (mesma base IANA do backend)
export function timeZones(): string[] {
  return typeof Intl.supportedValuesOf === 'function'
    ? Intl.supportedValuesOf('timeZone')
    : ['America/Sao_Paulo', 'UTC']
}
