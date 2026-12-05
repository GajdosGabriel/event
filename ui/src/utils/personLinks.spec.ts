import { describe, expect, it } from 'vitest'
import { linkPersonMentions } from './personLinks'

const person = (mentions: string[]) => ({ slug: 'jozef-halko', displayName: 'Mons. Jozef Haľko', mentions })

function parse(html: string) {
  return new DOMParser().parseFromString(html, 'text/html').body
}

describe('linkPersonMentions', () => {
  it('odkáže len prvý výskyt a na rovnakom mieste vezme dlhší úsek', () => {
    const body = parse(linkPersonMentions('<p>Mons. Jozef Haľko začal.</p><p>Biskup Haľko dodal.</p>', [person(['Haľko', 'Jozef Haľko'])]))
    const links = body.querySelectorAll('a[data-person]')
    expect(links).toHaveLength(1)
    expect(links[0]!.textContent).toBe('Jozef Haľko')
    expect(links[0]!.getAttribute('href')).toContain('jozef-halko')
    expect(body.textContent).toBe('Mons. Jozef Haľko začal.Biskup Haľko dodal.')
  })

  it('preskočí nadpis, existujúci odkaz aj časť dlhšieho slova', () => {
    const body = parse(linkPersonMentions('<h3>Haľko</h3><a href="https://x.sk">Haľko</a><p>Haľkovci a Haľko.</p>', [person(['Haľko'])]))
    const link = body.querySelector('p a[data-person]')!
    expect(link.previousSibling!.textContent).toBe('Haľkovci a ')
    expect(body.querySelectorAll('a[data-person]')).toHaveLength(1)
  })

  it('bez zmienok vráti pôvodné HTML', () => {
    expect(linkPersonMentions('<p>Text</p>', [person([])])).toBe('<p>Text</p>')
  })
})
