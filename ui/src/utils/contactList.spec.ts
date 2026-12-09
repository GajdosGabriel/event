import { describe, expect, it } from 'vitest'
import { parseContacts } from './contactList'

describe('parseContacts', () => {
  it('reads names from CSV, mail client and plain lines', () => {
    expect(parseContacts('Ján Novák;Jan@Example.com\n"Eva Malá" <eva@example.com>\nbez@example.com\n')).toEqual([
      { email: 'jan@example.com', name: 'Ján Novák' },
      { email: 'eva@example.com', name: 'Eva Malá' },
      { email: 'bez@example.com', name: null },
    ])
  })

  it('does not guess names when a line holds more addresses, and skips duplicates', () => {
    expect(parseContacts('a@example.com, b@example.com\nA@example.com\nhlavička')).toEqual([
      { email: 'a@example.com', name: null },
      { email: 'b@example.com', name: null },
    ])
  })
})
