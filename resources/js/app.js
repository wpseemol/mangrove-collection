import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm'

import carousel from './storefront/carousel'
import cartDrawer from './storefront/cart-drawer'
import cartDrawerPanel from './storefront/cart-drawer-panel'
import cartLayout from './storefront/cart-layout'
import cartSummary from './storefront/cart-summary'
import contactForm from './storefront/contact-form'
import priceCounter from './storefront/price-counter'
import productDetail from './storefront/product-detail'
import productGallery from './storefront/product-gallery'
import productSlider from './storefront/product-slider'
import scrollDirection from './storefront/scroll-direction'
import searchBox from './storefront/search-box'
import stickyHeader from './storefront/sticky-header'
import toaster, { toast } from './storefront/toaster'

window.toast = toast

Alpine.data('carousel', carousel)
Alpine.data('cartDrawerPanel', cartDrawerPanel)
Alpine.data('cartLayout', cartLayout)
Alpine.data('cartSummary', cartSummary)
Alpine.data('contactForm', contactForm)
Alpine.data('priceCounter', priceCounter)
Alpine.data('productDetail', productDetail)
Alpine.data('productGallery', productGallery)
Alpine.data('productSlider', productSlider)
Alpine.data('searchBox', searchBox)
Alpine.data('stickyHeader', stickyHeader)
Alpine.store('toasts', toaster)
Alpine.store('scroll', scrollDirection)
Alpine.store('cartDrawer', cartDrawer)

Livewire.start()
