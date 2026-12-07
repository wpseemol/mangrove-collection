/**
 * Shared scroll-direction state (`Alpine.store('scroll')`) for the mobile bottom menu and everything that sits
 * above it. `hidden` turns true while the visitor scrolls down and false again as soon as they scroll up,
 * reach the bottom of the page, or navigate to another page.
 *
 *   <nav x-data x-bind:class="$store.scroll.hidden && 'translate-y-full'">
 */
const MIN_DELTA = 8
const REVEAL_NEAR_TOP = 80
const REVEAL_NEAR_BOTTOM = 24

export default {
    hidden: false,
    lastY: 0,

    init() {
        this.lastY = window.scrollY

        window.addEventListener('scroll', () => this.update(), { passive: true })
        document.addEventListener('livewire:navigated', () => this.reset())
        // A focused field means the on-screen keyboard is open, where fixed bars should not jump around.
        document.addEventListener('focusin', (event) => {
            if (event.target instanceof HTMLElement && event.target.matches('input, textarea, select')) {
                this.hidden = false
            }
        })
    },

    reset() {
        this.hidden = false
        this.lastY = window.scrollY
    },

    update() {
        const y = Math.max(window.scrollY, 0)
        const delta = y - this.lastY

        if (Math.abs(delta) < MIN_DELTA) {
            return
        }

        const nearBottom = y + window.innerHeight >= document.documentElement.scrollHeight - REVEAL_NEAR_BOTTOM
        const typing = document.activeElement?.matches('input, textarea, select') ?? false

        this.hidden = delta > 0 && y > REVEAL_NEAR_TOP && !nearBottom && !typing
        this.lastY = y
    },
}
