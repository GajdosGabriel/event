import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import TagChips from './TagChips.vue'

const { route, push } = vi.hoisted(() => ({
  route: { name: 'events-public', path: '/akcie', params: {}, query: {} as Record<string, string> },
  push: vi.fn(),
}))

vi.mock('vue-router', async () => {
  const { RouterLinkStub } = await import('@vue/test-utils')
  return { RouterLink: RouterLinkStub, useRoute: () => route, useRouter: () => ({ push }) }
})

vi.mock('@/api/tags', () => ({
  indexTags: async () => [{
    group: 'format',
    label: 'Druh',
    tags: ['koncert', 'folklor', 'ples'].map((slug, id) => ({
      id, slug, name: slug, group: 'format', emoji: null, eventsCount: 1,
    })),
  }],
}))

async function mountChips(query: Record<string, string> = {}) {
  route.query = query
  const wrapper = mount(TagChips, { global: { stubs: { RouterLink: RouterLinkStub } } })
  await flushPromises()
  return wrapper
}

describe('TagChips – kombinácie štítkov nie sú odkazy', () => {
  beforeEach(() => push.mockClear())

  it('samotný štítok je odkaz na svoju stránku', async () => {
    const wrapper = await mountChips()

    const links = wrapper.findAllComponents(RouterLinkStub).map((link) => link.props('to'))

    expect(links).toContainEqual({ path: '/akcie/tema/koncert', query: {} })
    expect(wrapper.findAll('button')).toHaveLength(0)
  })

  it('pridanie ďalšieho štítka je tlačidlo, ktoré naviguje na kombináciu', async () => {
    const wrapper = await mountChips({ tags: 'koncert,folklor' })

    const links = wrapper.findAllComponents(RouterLinkStub).map((link) => link.props('to'))
    expect(links.filter((to) => JSON.stringify(to).includes('tags'))).toEqual([])

    const ples = wrapper.findAll('button').find((button) => button.text().includes('ples'))!
    await ples.trigger('click')

    expect(push).toHaveBeenCalledWith({ path: '/akcie', query: { tags: 'koncert,folklor,ples' } })
  })
})
