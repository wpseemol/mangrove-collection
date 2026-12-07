import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm'

import carousel from './storefront/carousel'
import toaster, { toast } from './storefront/toaster'

window.toast = toast

Alpine.data('carousel', carousel)
Alpine.store('toasts', toaster)

Livewire.start()
