import { describe, expect, it } from 'vitest'
import { moveItem, normalizeSlug } from './api'

describe('normalizeSlug', () => {
  it('segue a regra do backend', () => {
    expect(normalizeSlug('@Ana Pixel')).toBe('ana-pixel')
    expect(normalizeSlug('  Estúdio  São João!! ')).toBe('estudio-sao-joao')
    expect(normalizeSlug('--a--b--')).toBe('a-b')
    expect(normalizeSlug('x'.repeat(40))).toHaveLength(30)
  })
})

describe('moveItem', () => {
  it('troca vizinhos e ignora as pontas', () => {
    expect(moveItem(['a', 'b', 'c'], 0, 1)).toEqual(['b', 'a', 'c'])
    expect(moveItem(['a', 'b', 'c'], 2, -1)).toEqual(['a', 'c', 'b'])
    expect(moveItem(['a', 'b'], 0, -1)).toEqual(['a', 'b'])
    expect(moveItem(['a', 'b'], 1, 1)).toEqual(['a', 'b'])
  })
})
