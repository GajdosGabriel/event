import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { isChunkLoadError, reloadOnStaleChunk } from './chunkReload'

describe('chunkReload', () => {
  const reload = vi.fn()
  const assign = vi.fn()

  beforeEach(() => {
    sessionStorage.clear()
    reload.mockReset()
    assign.mockReset()
    vi.stubGlobal('location', { reload, assign })
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-12-15T12:00:00Z'))
  })

  afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllGlobals()
  })

  it('recognizes dynamic import and preload failures', () => {
    expect(isChunkLoadError(new TypeError('Failed to fetch dynamically imported module: https://tixio.eu/assets/x.js'))).toBe(true)
    expect(isChunkLoadError(new Error('Importing a module script failed.'))).toBe(true)
    expect(isChunkLoadError(new Error('Unable to preload CSS for /assets/x.css'))).toBe(true)
    expect(isChunkLoadError(new Error('Network Error'))).toBe(false)
    expect(isChunkLoadError(null)).toBe(false)
  })

  it('reloads once and prevents immediate reload loops', () => {
    expect(reloadOnStaleChunk('/admin/system-logs')).toBe(true)
    expect(assign).toHaveBeenCalledWith('/admin/system-logs')

    expect(reloadOnStaleChunk('/admin/system-logs')).toBe(false)
    expect(assign).toHaveBeenCalledTimes(1)

    vi.advanceTimersByTime(16_000)
    expect(reloadOnStaleChunk()).toBe(true)
    expect(reload).toHaveBeenCalledTimes(1)
  })
})
