import { describe, expect, it } from 'vitest'
import { formatDay, formatMoney, formatShortDay, moneyInput, parseMoney } from './format'

describe('parseMoney', () => {
  it.each([
    ['150', 15000],
    ['150,5', 15050],
    ['150,50', 15050],
    ['1.234,56', 123456],
    ['1234.56', 123456],
    ['R$ 99,90', 9990],
    ['0,05', 5],
    ['', 0],
  ])('"%s" vira %i centavos', (input, cents) => {
    expect(parseMoney(input)).toBe(cents)
  })

  it('recusa texto que não é valor', () => {
    expect(parseMoney('abc,12x')).toBeNull()
    expect(parseMoney('1-2,00')).toBeNull()
    expect(parseMoney('-10')).toBeNull()
    expect(parseMoney('12,345')).toBe(1234500)
  })
})

describe('formatMoney e moneyInput', () => {
  it('formata centavos na moeda informada', () => {
    expect(formatMoney(15050, 'BRL').replace(/\s/g, ' ')).toBe('R$ 150,50')
    expect(formatMoney(1000, 'USD')).toContain('10,00')
  })

  it('volta para texto editável sem perder centavos', () => {
    expect(moneyInput(15050)).toBe('150,50')
    expect(parseMoney(moneyInput(123456))).toBe(123456)
  })
})

describe('datas puras de prazo', () => {
  it('não mudam de dia por causa do fuso', () => {
    expect(formatDay('2026-12-28')).toBe('28 de dez. de 2026')
    expect(formatShortDay('2026-01-01')).toBe('01 de jan.')
  })
})
