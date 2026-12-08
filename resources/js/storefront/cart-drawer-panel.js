/**
 * Mini-cart sheet: auto-closes after a short delay, but the timer pauses while
 * the pointer is inside the drawer. Stays closed after a full page load/refresh.
 */
const AUTO_CLOSE_MS = 4500

export default function cartDrawerPanel() {
    return {
        open: false,
        timer: null,
        hovering: false,

        init() {
            this.open = this.$wire.entangle('open')

            // Full document load only — not on later Livewire re-renders of this panel.
            if (! window.__mcCartDrawerBootstrapped) {
                window.__mcCartDrawerBootstrapped = true
                this.forceClose()
            }

            this.$watch('open', (value) => {
                this.$store.cartDrawer.open = Boolean(value)

                if (value) {
                    this.scheduleClose()
                } else {
                    this.clearTimer()
                }
            })

            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.forceClose()
                }
            })
        },

        destroy() {
            this.clearTimer()
        },

        forceClose() {
            this.clearTimer()
            this.hovering = false
            this.open = false
            this.$store.cartDrawer.open = false

            try {
                this.$wire.set('open', false)
            } catch (error) {
                // Wire may be unavailable during teardown.
            }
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
