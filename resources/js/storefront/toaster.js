import { Alpine } from '../../../vendor/livewire/livewire/dist/livewire.esm'

/**
 * Small replacement for the `sonner` toasts the React storefront used.
 *
 * From JavaScript:  toast.success('Added to cart', { description: 'Hilsa', action: { label: 'View cart', href: '/cart' } })
 * From Livewire:    $this->dispatch('toast', type: 'success', message: 'Saved', description: '...')
 */

let nextId = 1

const toaster = {
  items: [],

  push(type, message, options = {}) {
    const id = nextId++
    this.items.push({ id, type, message, description: options.description ?? null, action: options.action ?? null })
    setTimeout(() => this.dismiss(id), options.duration ?? 4000)
  },

  dismiss(id) {
    this.items = this.items.filter((item) => item.id !== id)
  },
}

const store = () => Alpine.store('toasts') ?? toaster

export const toast = Object.assign((message, options) => store().push('default', message, options), {
  success: (message, options) => store().push('success', message, options),
  error: (message, options) => store().push('error', message, options),
  info: (message, options) => store().push('info', message, options),
})

window.addEventListener('toast', (event) => {
  const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail
  if (!detail?.message) return
  store().push(detail.type ?? 'default', detail.message, detail)
})

export default toaster
