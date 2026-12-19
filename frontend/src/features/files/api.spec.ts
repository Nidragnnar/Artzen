import { describe, expect, it } from 'vitest'
import { formatBytes } from './api'

describe('formatBytes', () => {
  it('mostra bytes, KB, MB e GB com vírgula', () => {
    expect(formatBytes(512)).toBe('512 B')
    expect(formatBytes(1536)).toBe('1,5 KB')
    expect(formatBytes(50 * 1024 * 1024)).toBe('50 MB')
    expect(formatBytes(3.25 * 1024 ** 3)).toBe('3,3 GB')
  })
})
