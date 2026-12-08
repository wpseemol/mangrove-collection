/**
 * Mini-cart sheet: auto-closes after a short delay, but the timer pauses while
 * the pointer (or focus) is inside the drawer.
 *
 * Used with Livewire CartManager `open` via Alpine entangle.
 */
const AUTO_CLOSE_MS = 4500

export default function cartDrawerPanel() {
    return {
        open: this.$wire.entangle('open'),
        timer: null,
        hovering: false,

        init() {
            this.$watch('open', (value) => {
                this.$store.cartDrawer.open = value

                if (value) {
                    this.scheduleClose()
                } else {
                    this.clearTimer()
                }
            })

            if (this.open) {
                this.scheduleClose()
            }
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
