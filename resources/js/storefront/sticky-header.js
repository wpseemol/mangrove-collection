/**
 * Sticky header that slides out of view while the visitor scrolls down and returns as soon as they scroll up.
 *
 *   <header x-data="stickyHeader" x-bind:class="{ '-translate-y-full': hidden }"
 *           x-on:scroll.window.passive="onScroll()" x-on:focusin="reveal()">
 *
 * `menu` belongs to the mobile menu sheet that lives inside the header.
 * The mini-cart uses Alpine.store('cartDrawer').open so scrolling does not hide the bar while it is open.
 */
const MIN_DELTA = 6

export default function stickyHeader() {
    return {
        menu: false,
        hidden: false,
        lastY: 0,

        init() {
            this.lastY = window.scrollY
        },

        onScroll() {
            const y = Math.max(window.scrollY, 0)
            const delta = y - this.lastY

            if (Math.abs(delta) < MIN_DELTA) {
                return
            }

            // Keep the bar while typing in the search box, and always near the top of the page.
            const searching = this.$el.contains(document.activeElement) && document.activeElement?.matches('input, textarea')
            const pastHeader = y > this.$el.offsetHeight + 24
            const cartOpen = Boolean(this.$store.cartDrawer?.open)

            this.hidden = delta > 0 && pastHeader && !searching && !this.menu && !cartOpen
            this.lastY = y
        },

        reveal() {
            this.hidden = false
        },
    }
}
