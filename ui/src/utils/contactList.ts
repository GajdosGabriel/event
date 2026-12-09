export interface ParsedContact {
  email: string
  name: string | null
}

const EMAIL = /[^\s<>,;"'()]+@[^\s<>,;"'()]+\.[^\s<>,;"'().]+/g

/**
 * Zoznam kontaktov vložený z tabuľky, CSV či poštového programu: „Meno, e-mail",
 * „Meno <e-mail>", len adresy. Riadok s jednou adresou nesie meno vo zvyšku
 * textu; pri viacerých adresách na riadku sa mená nehádajú.
 */
export function parseContacts(text: string): ParsedContact[] {
  const found = new Map<string, ParsedContact>()

  for (const line of text.split(/\r?\n/)) {
    const emails = line.match(EMAIL) ?? []
    const rest = emails.length === 1
      ? line.replace(emails[0]!, ' ').replace(/[<>,;"()\t]+/g, ' ').replace(/\s+/g, ' ').trim()
      : ''

    for (const raw of emails) {
      const email = raw.toLowerCase()
      const name = rest.slice(0, 190) || found.get(email)?.name || null
      found.set(email, { email, name })
    }
  }

  return [...found.values()]
}
