import { beforeEach, describe, expect, it } from 'vitest'
import { forgetCanal, rememberCanal, useRecentViews } from './useRecentViews'

const visit = (id: number, day = 1) =>
  rememberCanal({ id, name: `Zbor ${id}`, slug: `zbor-${id}` }, new Date(2026, 11, day, 12))

const shown = () => useRecentViews().canals.value.map(c => c.id)

describe('useRecentViews', () => {
  beforeEach(() => localStorage.clear())

  it('ukazuje najviac tri kanály od naposledy otvoreného, bez duplicít', () => {
    for (const id of [1, 2, 3, 4, 2]) visit(id)
    expect(shown()).toEqual([2, 4, 3])
  })

  it('kanál, ku ktorému sa návštevník vracia, drží prvé miesto', () => {
    visit(1, 1)
    visit(1, 4)
    for (const id of [2, 3, 4, 5]) visit(id, 5)
    expect(shown()).toEqual([1, 5, 4])
  })

  it('opakované otvorenie v ten istý deň z kanála domáci nerobí', () => {
    visit(1)
    visit(1)
    for (const id of [2, 3, 4]) visit(id)
    expect(shown()).toEqual([4, 3, 2])
  })

  it('domáci kanál nevypadne ani po mnohých iných', () => {
    visit(1, 1)
    visit(1, 2)
    for (let id = 2; id <= 30; id++) visit(id, 3)
    expect(shown()[0]).toBe(1)
  })

  it('zápis bez slugu (z podujatia) ponechá známy slug', () => {
    visit(1)
    rememberCanal({ id: 1, name: 'Zbor 1' })
    expect(useRecentViews().canals.value[0].slug).toBe('zbor-1')
  })

  it('zabudne kanál, ktorý už neexistuje', () => {
    visit(1)
    visit(2)
    forgetCanal(2)
    expect(shown()).toEqual([1])
  })

  it('poškodené úložisko nezhodí stránku', () => {
    localStorage.setItem('recent_views:canals', '{nie je json')
    expect(shown()).toEqual([])
  })

  it('vymazanie jedného kanála ostatné ponechá', () => {
    visit(1)
    visit(2)
    const views = useRecentViews()
    views.forget(2)
    expect(views.canals.value.map(c => c.id)).toEqual([1])
    expect(shown()).toEqual([1])
  })
})
