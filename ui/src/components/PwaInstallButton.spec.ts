import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import PwaInstallButton from './PwaInstallButton.vue'
import { _resetPwaInstallForTests, usePwaInstall } from '@/composables/usePwaInstall'

describe('PwaInstallButton', () => {
  beforeEach(() => {
    _resetPwaInstallForTests()
  })

  it('je v pätičke vždy zobrazené aj bez beforeinstallprompt', () => {
    const wrapper = mount(PwaInstallButton, { props: { variant: 'footer' } })
    expect(wrapper.find('button').exists()).toBe(true)
    expect(wrapper.text().trim()).toBeTruthy()
  })

  it('otvorí pomocný modal, keď prehliadač neponúka beforeinstallprompt', async () => {
    const { helpModalOpen } = usePwaInstall()
    const wrapper = mount(PwaInstallButton, { props: { variant: 'footer' } })
    await wrapper.find('button').trigger('click')
    expect(helpModalOpen.value).toBe(true)
  })

  it('spustí natívnu inštaláciu, keď prišiel beforeinstallprompt', async () => {
    const prompt = vi.fn().mockResolvedValue(undefined)
    const event = Object.assign(new Event('beforeinstallprompt', { cancelable: true }), {
      prompt,
      userChoice: Promise.resolve({ outcome: 'accepted' as const, platform: 'web' }),
    })

    const { helpModalOpen, isInstalled } = usePwaInstall()
    window.dispatchEvent(event)

    const wrapper = mount(PwaInstallButton, { props: { variant: 'mobile-menu' } })
    await wrapper.find('button').trigger('click')
    await Promise.resolve()

    expect(event.defaultPrevented).toBe(true)
    expect(prompt).toHaveBeenCalledTimes(1)
    expect(helpModalOpen.value).toBe(false)
    expect(isInstalled.value).toBe(true)
  })

  it('v mobilnom menu sa skryje po nainštalovaní, v pätičke ostáva', () => {
    window.dispatchEvent(new Event('appinstalled'))

    const mobile = mount(PwaInstallButton, { props: { variant: 'mobile-menu' } })
    const footer = mount(PwaInstallButton, { props: { variant: 'footer' } })

    expect(mobile.find('button').exists()).toBe(false)
    expect(footer.find('button').exists()).toBe(true)
  })
})
