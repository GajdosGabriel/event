/**
 * Mená osôb v popise podujatia ako odkazy na ich profily. Úseky textu hľadá
 * backend (`persons[].mentions`, vie skloňovať); tu sa len prvý výskyt každej
 * osoby obalí odkazom. Nadpisy, existujúce odkazy a kód sa nechávajú tak.
 */
import { publicPersonPath } from '@/utils/publicUrl'

export interface LinkablePerson {
  slug: string
  displayName: string
  mentions: string[]
}

const SKIP = 'a, h1, h2, h3, h4, h5, h6, code, pre'
const LETTER = /[\p{L}\p{M}]/u

/** Pozícia `needle` ako celého slova, `-1` keď v texte nie je. */
function wordIndex(text: string, needle: string): number {
  for (let i = text.indexOf(needle); i !== -1; i = text.indexOf(needle, i + 1)) {
    if (!LETTER.test(text.charAt(i - 1)) && !LETTER.test(text.charAt(i + needle.length))) return i
  }
  return -1
}

function linkFirst(doc: Document, person: LinkablePerson): void {
  const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT)
  for (let n = walker.nextNode(); n; n = walker.nextNode()) {
    const node = n as Text
    if (node.parentElement?.closest(SKIP)) continue

    // Najskorší výskyt; na rovnakom mieste dlhší („Jozef Haľko" pred „Haľko").
    let best: { start: number; length: number } | null = null
    for (const mention of person.mentions) {
      const start = wordIndex(node.data, mention)
      if (start !== -1 && (!best || start < best.start || (start === best.start && mention.length > best.length))) {
        best = { start, length: mention.length }
      }
    }
    if (!best) continue

    const name = node.splitText(best.start)
    name.splitText(best.length)
    const a = doc.createElement('a')
    a.setAttribute('href', publicPersonPath(person.slug))
    a.setAttribute('data-person', '')
    a.setAttribute('title', person.displayName)
    a.className = 'font-semibold text-blue-600 no-underline hover:underline'
    name.replaceWith(a)
    a.append(name)
    return
  }
}

export function linkPersonMentions(html: string, persons: LinkablePerson[]): string {
  const mentioned = persons.filter(person => person.mentions.length > 0)
  if (!html || mentioned.length === 0) return html
  const doc = new DOMParser().parseFromString(html, 'text/html')
  mentioned.forEach(person => linkFirst(doc, person))
  return doc.body.innerHTML
}
