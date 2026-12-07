/**
 * Header / bottom-nav cart badge. Starts from the server-rendered values and follows the
 * `cart-updated` browser event ({ count, subtotal }) that Livewire components dispatch.
 */
export default function cartSummary(count = 0, subtotal = '', currencySymbol = '৳') {
    return {
        count,
        subtotal,

        get badge() {
            return this.count > 99 ? '99+' : String(this.count)
        },

        get caption() {
            return `${this.count} item${this.count === 1 ? '' : 's'}`
        },

        update(detail = {}) {
            this.count = Number(detail.count ?? this.count) || 0

            if (typeof detail.subtotal === 'number') {
                const amount = detail.subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                this.subtotal = `${amount} ${currencySymbol}`
            } else if (typeof detail.subtotal === 'string' && detail.subtotal !== '') {
                this.subtotal = detail.subtotal
            }
        },
    }
}
