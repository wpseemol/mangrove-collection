/**
 * Product page purchase box: variant choice, quantity and the cart buttons.
 *
 *   x-data="productDetail({ variants: [...], variantId: 12, slug: 'hilsa' })"
 *
 * Variants carry preformatted `price` / `compare` labels from the server.
 */
export default ({ variants = [], variantId = null, slug = '' } = {}) => ({
    variants,
    variantId,
    slug,
    quantity: 1,

    get variant() {
        return this.variants.find((option) => option.id === this.variantId) ?? null
    },

    get inStock() {
        return this.variant?.in_stock ?? false
    },

    select(id) {
        this.variantId = id
        this.quantity = 1
    },

    addToCart(buyNow = false) {
        window.Livewire.dispatch('cart-add', {
            variantId: this.variant?.id ?? null,
            quantity: this.quantity,
            buyNow,
            slug: this.slug,
        })
    },
})
