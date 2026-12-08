/**
 * Animated money display for cart totals (Motion spring).
 *
 * Wrap with a Livewire-updated amount host:
 *
 *   <span data-price-amount="340.00">
 *     <span wire:ignore x-data="priceCounter(340, '৳')" x-text="display"></span>
 *   </span>
 */
import { animate } from 'motion'

function formatPrice(amount, symbol) {
    return `${Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} ${symbol}`
}

export default function priceCounter(initial = 0, symbol = '৳') {
    return {
        display: formatPrice(initial, symbol),
        current: Number(initial) || 0,
        symbol,
        controls: null,
        observer: null,
        host: null,

        init() {
            this.display = formatPrice(this.current, this.symbol)
            this.host = this.$el.closest('[data-price-amount]')

            if (! this.host || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return
            }

            this.observer = new MutationObserver(() => {
                const next = Number(this.host.dataset.priceAmount)

                if (! Number.isNaN(next)) {
                    this.go(next)
                }
            })

            this.observer.observe(this.host, { attributes: true, attributeFilter: ['data-price-amount'] })
        },

        destroy() {
            this.controls?.stop()
            this.observer?.disconnect()
        },

        go(to) {
            const target = Number(to) || 0

            if (target === this.current) {
                this.display = formatPrice(target, this.symbol)

                return
            }

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.current = target
                this.display = formatPrice(target, this.symbol)

                return
            }

            const from = this.current

            this.controls?.stop()
            this.current = target
            this.controls = animate(from, target, {
                type: 'spring',
                stiffness: 180,
                damping: 22,
                mass: 0.8,
                onUpdate: (latest) => {
                    this.display = formatPrice(latest, this.symbol)
                },
                onComplete: () => {
                    this.display = formatPrice(target, this.symbol)
                },
            })
        },
    }
}
