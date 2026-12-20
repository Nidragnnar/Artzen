import { describe, expect, it } from 'vitest'
import { formatBytes, usageRatio } from './api'

describe('usageRatio', () => {
  it('ilimitado devolve null', () => {
    expect(usageRatio('clients', 50, null)).toBeNull()
  })

  it('conta unidades e limita a 1', () => {
    expect(usageRatio('clients', 5, 10)).toBe(0.5)
    expect(usageRatio('clients', 12, 10)).toBe(1)
  })

  it('armazenamento compara bytes com MB', () => {
    expect(usageRatio('storage_mb', 250 * 1024 * 1024, 500)).toBe(0.5)
  })
})

describe('formatBytes', () => {
  it('formata em KB, MB e GB com vírgula', () => {
    expect(formatBytes(2048)).toBe('2 KB')
    expect(formatBytes(1.5 * 1024 * 1024)).toBe('1,5 MB')
    expect(formatBytes(500 * 1024 * 1024)).toBe('500 MB')
    expect(formatBytes(10 * 1024 ** 3)).toBe('10 GB')
  })
})
