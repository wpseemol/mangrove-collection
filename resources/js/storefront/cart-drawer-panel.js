/**
 * Mini-cart sheet Alpine component.
 * Pass Livewire's entangled `open` from Blade so Alpine's interceptor can bind it:
 *
 *   x-data="cartDrawerPanel($wire.entangle('open'))"
 *
 * Opens when Livewire sets `open` (cart-add / cart-open); auto-closes after a
 * short delay unless the pointer is over the drawer.
 */
const AUTO_CLOSE_MS = 4500

export default function cartDrawerPanel(open) {
    return {
        open,
        timer: null,
        hovering: false,

        init() {
            this.$watch('open', (value) => {
                this.$store.cartDrawer.open = Boolean(value)

                if (value) {
                    this.scheduleClose()
                } else {
                    this.clearTimer()
                }
            })
        },

        destroy() {
            this.clearTimer()
        },

        onEnter() {
            this.hovering = true
            this.clearTimer()
        },

        onLeave() {
            this.hovering = false

            if (this.open) {
                this.scheduleClose()
            }
        },

        scheduleClose() {
            this.clearTimer()

            if (this.hovering || ! this.open) {
                return
            }

            this.timer = window.setTimeout(() => {
                if (! this.hovering && this.open) {
                    this.open = false
                }
            }, AUTO_CLOSE_MS)
        },

        clearTimer() {
            if (this.timer) {
                window.clearTimeout(this.timer)
                this.timer = null
            }
        },
    }
}
