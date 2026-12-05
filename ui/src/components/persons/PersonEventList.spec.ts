import { describe, expect, it } from 'vitest'
import { mount, RouterLinkStub } from '@vue/test-utils'
import PersonEventList from './PersonEventList.vue'
import type { PersonEvent } from '@/api/persons'

function event(id: number, startAt: string): PersonEvent {
  return {
    id, name: `Podujatie ${id}`, slug: null, startAt, endAt: null,
    imageUrl: null, canalName: 'Zbor', municipality: 'Bratislava', role: 'speaker',
  }
}

const mountList = (events: PersonEvent[], compact: boolean) =>
  mount(PersonEventList, { props: { events, compact }, global: { stubs: { RouterLink: RouterLinkStub } } })

describe('PersonEventList', () => {
  it('shows the history by months, a few at first and more on demand', async () => {
    const events = [
      ...[20, 19, 18].map((day) => event(day, `2026-11-${day}T12:00:00Z`)),
      ...[9, 8, 7, 6].map((day) => event(day, `2026-10-0${day}T12:00:00Z`)),
    ]
    const wrapper = mountList(events, true)

    expect(wrapper.findAll('li')).toHaveLength(5)
    expect(wrapper.findAll('h3')).toHaveLength(2)

    await wrapper.find('button').trigger('click')

    expect(wrapper.findAll('li')).toHaveLength(7)
    expect(wrapper.find('button').exists()).toBe(false)
  })

  it('lists every upcoming event', () => {
    const wrapper = mountList([1, 2, 3, 4, 5, 6].map((id) => event(id, `2027-01-0${id}T12:00:00Z`)), false)

    expect(wrapper.findAll('li')).toHaveLength(6)
    expect(wrapper.find('button').exists()).toBe(false)
  })
})
