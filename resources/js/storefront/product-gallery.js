/**
 * Product media: hover zoom for photos, a full-size lightbox with arrow keys and a popup video player.
 *
 *   x-data="productGallery({ items: [{ type: 'image', src }, { type: 'video', url }] })"
 */
export default ({ items = [] } = {}) => ({
    items,
    index: 0,
    lightbox: false,
    videoOpen: false,
    zooming: false,
    origin: { x: 50, y: 50 },

    get active() {
        return this.items[this.index] ?? this.items[0] ?? null
    },

    get isVideo() {
        return this.active?.type === 'video'
    },

    get activeImage() {
        return this.active?.type === 'image' ? this.active.src : null
    },

    get imageCount() {
        return this.items.filter((item) => item.type === 'image').length
    },

    get imagePosition() {
        return this.items.slice(0, this.index + 1).filter((item) => item.type === 'image').length || 1
    },

    get zoomStyle() {
        return this.zooming ? `transform-origin: ${this.origin.x}% ${this.origin.y}%` : ''
    },

    canHover() {
        return window.matchMedia('(hover: hover) and (pointer: fine)').matches
    },

    goImage(step) {
        const imageIndexes = this.items
            .map((item, index) => (item.type === 'image' ? index : -1))
            .filter((index) => index >= 0)
        if (imageIndexes.length < 2) return
        const current = imageIndexes.indexOf(this.index)
        this.index = imageIndexes[(current < 0 ? 0 : current + step + imageIndexes.length) % imageIndexes.length]
    },

    startZoom() {
        if (this.canHover()) this.zooming = true
    },

    move(event) {
        if (!this.canHover()) return
        const rect = this.$refs.stage?.getBoundingClientRect()
        if (!rect) return
        const x = ((event.clientX - rect.left) / rect.width) * 100
        const y = ((event.clientY - rect.top) / rect.height) * 100
        this.origin = { x: Math.min(100, Math.max(0, x)), y: Math.min(100, Math.max(0, y)) }
    },
})
