import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createRouter, createMemoryHistory, type Router } from 'vue-router'

const { get } = vi.hoisted(() => ({ get: vi.fn() }))
vi.mock('@/api/index', () => ({ default: { get, post: vi.fn(), delete: vi.fn() } }))

import ResourceIndexPage from './ResourceIndexPage.vue'
import { t } from '@/i18n'

function pagedResponse(currentPage: number, lastPage = 5) {
  return { data: { data: [], meta: { current_page: currentPage, last_page: lastPage } } }
}

async function mountAt(path: string, scope: 'dashboard' | 'admin' = 'dashboard') {
  const router: Router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/:pathMatch(.*)*', component: { template: '<div />' } }],
  })
  await router.push(path)

  const wrapper = mount(ResourceIndexPage, {
    props: { resource: 'event' as const, scope },
    global: { plugins: [router] },
  })
  await flushPromises()

  return { wrapper, router }
}

/** Parametre posledného volania API. */
function lastParams() {
  const calls = get.mock.calls
  return calls[calls.length - 1]?.[1]?.params as Record<string, unknown>
}

describe('ResourceIndexPage — stránkovanie v adrese', () => {
  beforeEach(() => {
    localStorage.clear()
    get.mockReset()
    get.mockImplementation((_url: string, config: { params: { page: number } }) =>
      Promise.resolve(pagedResponse(config.params.page)))
  })

  it('načíta stranu z adresy — návrat z detailu nespadne na prvú stranu', async () => {
    await mountAt('/dashboard/events?page=3')

    expect(lastParams()['page']).toBe(3)
  })

  it('obnoví filter pozornosti z odkazu v admine a zrušením ho odstráni aj z API', async () => {
    const { wrapper, router } = await mountAt('/admin/events?attention=missing_image', 'admin')
    expect(lastParams().attention).toBe('missing_image')
    const attention = wrapper.findAll('select').find(select => select.find('option[value="missing_image"]').exists())!
    expect((attention.element as HTMLSelectElement).value).toBe('missing_image')
    await wrapper.get('.index-list button').trigger('click')
    await flushPromises()
    expect(lastParams().attention).toBeUndefined()
    expect(router.currentRoute.value.query).toEqual({})
    wrapper.unmount()
  })

  it('odkaz v navigácii zruší filtre aj pri opätovnom použití stránky', async () => {
    const { wrapper, router } = await mountAt('/dashboard/events?attention=missing_image&q=kino&page=3')
    await router.push('/dashboard/events')
    await flushPromises()
    expect(lastParams()).not.toHaveProperty('attention')
    expect(lastParams()).not.toHaveProperty('search')
    expect(lastParams().page).toBe(1)
    expect(router.currentRoute.value.query).toEqual({})
    wrapper.unmount()
  })

  it('prestránkovanie zapíše stranu do adresy a nechá filtre na mieste', async () => {
    const { wrapper, router } = await mountAt('/dashboard/events?q=kino')

    await wrapper.findAll('.page-btn')[1]!.trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.query).toEqual({ q: 'kino', page: '2' })
    expect(lastParams()['page']).toBe(2)
  })

  it('tlačidlo „späť" dotiahne predchádzajúcu stranu', async () => {
    const { wrapper, router } = await mountAt('/dashboard/events')

    await wrapper.findAll('.page-btn')[2]!.trigger('click')
    await flushPromises()
    expect(lastParams()['page']).toBe(3)

    router.back()
    await flushPromises()

    expect(router.currentRoute.value.query['page']).toBeUndefined()
    expect(lastParams()['page']).toBe(1)
  })

  it('zmena filtra zhodí stranu — v užšom výsledku nemusí existovať', async () => {
    const { wrapper, router } = await mountAt('/dashboard/events?page=4')
    expect(lastParams()['page']).toBe(4)

    const sort = wrapper.findAll('select')
      .find((s) => s.findAll('option').some((o) => o.attributes('value') === 'oldest'))!
    await sort.setValue('oldest')
    await flushPromises()

    expect(lastParams()['page']).toBe(1)
    expect(router.currentRoute.value.query['page']).toBeUndefined()
  })

  it('návrat na holú adresu obnoví naposledy použité filtre aj stranu', async () => {
    const first = await mountAt('/dashboard/events?status=draft&page=2')
    first.wrapper.unmount()

    const { wrapper, router } = await mountAt('/dashboard/events')

    expect(lastParams()['status']).toBe('draft')
    expect(lastParams()['page']).toBe(2)
    expect(router.currentRoute.value.query).toEqual({ status: 'draft', page: '2' })
    wrapper.unmount()
  })

  it('zrušenie filtrov ich zabudne', async () => {
    const first = await mountAt('/dashboard/events?status=draft')
    await first.wrapper.get('.index-list button').trigger('click')
    await flushPromises()
    first.wrapper.unmount()

    const { wrapper } = await mountAt('/dashboard/events')

    expect(lastParams()).not.toHaveProperty('status')
    wrapper.unmount()
  })

  it('odkaz s vlastnými filtrami má prednosť pred uloženými', async () => {
    const first = await mountAt('/dashboard/events?status=draft')
    first.wrapper.unmount()

    const { wrapper } = await mountAt('/dashboard/events?phase=today')

    expect(lastParams()).not.toHaveProperty('status')
    expect(lastParams()['phase']).toBe('today')
    wrapper.unmount()
  })
})

// Regression coverage for refresh and empty-state behavior.
describe('ResourceIndexPage — refresh', () => {
  beforeEach(() => { localStorage.clear(); get.mockReset() })
  it('retains rows during refresh and after a failure, then offers retry', async () => {
    get.mockResolvedValueOnce({ data: { data: [{ id: 1, name: 'Existing event' }], meta: { current_page: 1, last_page: 2 } } })
    const { wrapper } = await mountAt('/dashboard/events')
    let reject!: (reason: Error) => void
    get.mockReturnValueOnce(new Promise((_resolve, fail) => { reject = fail }))
    await wrapper.findAll('.page-btn')[1]!.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Existing event')
    expect(wrapper.get('.index-list').classes()).toContain('opacity-50')
    reject(new Error('offline')); await flushPromises()
    expect(wrapper.text()).toContain('Existing event')
    expect(wrapper.find('[role="alert"] button').exists()).toBe(true)
    wrapper.unmount()
  })
  it('clears active filters instead of offering an unauthorized create action', async () => {
    get.mockResolvedValue({ data: { data: [], meta: { current_page: 1, last_page: 1, permissions: { create: false } } } })
    const { wrapper, router } = await mountAt('/dashboard/events?q=missing')
    expect(wrapper.find('a[href="/dashboard/events/create"]').exists()).toBe(false)
    await wrapper.get('.index-list button').trigger('click'); await flushPromises()
    expect(router.currentRoute.value.query).toEqual({})
    expect(lastParams().search).toBeUndefined()
    wrapper.unmount()
  })
})

describe('ResourceIndexPage — zjednodušený dashboard events', () => {
  beforeEach(() => {
    localStorage.clear()
    get.mockReset()
  })

  it('skryje lištu filtrov pri ≤ 5 akciách bez aktívneho filtra', async () => {
    get.mockResolvedValue({
      data: {
        data: [{ id: 1, name: 'Event 1' }, { id: 2, name: 'Event 2' }],
        meta: { current_page: 1, last_page: 1, total: 2 },
      },
    })
    const { wrapper } = await mountAt('/dashboard/events')

    expect(wrapper.find('[role="tablist"]').exists()).toBe(false)
    expect(wrapper.find('select').exists()).toBe(false)
    wrapper.unmount()
  })

  it('pri > 5 akciách zobrazí rýchle záložky, zoradenie a hľadanie bez admin filtrov', async () => {
    get.mockResolvedValue({
      data: {
        data: [{ id: 1, name: 'Event 1' }],
        meta: { current_page: 1, last_page: 2, total: 8 },
      },
    })
    const { wrapper } = await mountAt('/dashboard/events')

    expect(wrapper.find('[role="tablist"]').exists()).toBe(true)
    expect(wrapper.findAll('select').some(s => s.find('option[value="missing_image"]').exists())).toBe(false)
    expect(wrapper.findAll('select').some(s => s.find('option[value="notice"]').exists())).toBe(false)
    expect(wrapper.find('input[type="date"]').exists()).toBe(false)

    const draftsTab = wrapper.findAll('[role="tab"]').find(tab => tab.text().includes(t('filters.tabs.drafts')))!
    await draftsTab.trigger('click')
    await flushPromises()

    expect(lastParams()['status']).toBe('draft')
    expect(lastParams()['page']).toBe(1)
    wrapper.unmount()
  })

  it('zobrazí lištu pri odkaze s aktívnym filtrom aj keď je výsledok ≤ 5 akcií', async () => {
    get.mockResolvedValue({
      data: {
        data: [{ id: 1, name: 'Draft 1' }],
        meta: { current_page: 1, last_page: 1, total: 1 },
      },
    })
    const { wrapper } = await mountAt('/dashboard/events?status=draft')

    expect(wrapper.find('[role="tablist"]').exists()).toBe(true)
    const draftsTab = wrapper.findAll('[role="tab"]').find(tab => tab.text().includes(t('filters.tabs.drafts')))!
    expect(draftsTab.classes()).toContain('active')
    wrapper.unmount()
  })
})
