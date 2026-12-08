/**
 * Cart page: expand the product table full-width when nothing is selected;
 * slide the order summary in with Motion when something is selected.
 *
 * Driven by `data-has-selected` so Livewire morphs stay in sync.
 */
import { animate } from 'motion'

const DESKTOP = '(min-width: 1024px)'
const WIDTH = 380
const GAP = 32

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

export default function cartLayout(initialSelected = false) {
    return {
        hasSelected: Boolean(initialSelected),
        controls: null,
        observer: null,
        media: null,

        init() {
            this.media = window.matchMedia(DESKTOP)

            this.$nextTick(() => {
                this.syncFromDom(false)
                this.bind()
            })
        },

        destroy() {
            this.controls?.stop()
            this.observer?.disconnect()
            this.media?.removeEventListener?.('change', this._onMedia)
        },

        bind() {
            this._onMedia = () => this.apply(false)
            this.media.addEventListener('change', this._onMedia)

            this.observer = new MutationObserver(() => this.syncFromDom(true))
            this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-has-selected'] })

            document.addEventListener('livewire:morph', () => {
                this.$nextTick(() => this.syncFromDom(false))
            })
        },

        syncFromDom(animated) {
            const next = this.$el.dataset.hasSelected === '1' || this.$el.dataset.hasSelected === 'true'

            if (next === this.hasSelected && this.$refs.summary?.dataset.layoutReady === '1') {
                return
            }

            this.hasSelected = next
            this.apply(animated)
        },

        apply(animated = true) {
            const panel = this.$refs.summary

            if (! panel) {
                return
            }

            const desktop = this.media.matches
            const open = this.hasSelected

            this.controls?.stop()
            panel.dataset.layoutReady = '1'
            panel.style.overflow = 'hidden'
            panel.style.flexShrink = '0'
            panel.style.pointerEvents = open ? 'auto' : 'none'
            panel.setAttribute('aria-hidden', open ? 'false' : 'true')

            if (! animated || prefersReducedMotion()) {
                this.snap(panel, open, desktop)

                return
            }

            if (desktop) {
                if (open && (! panel.style.width || panel.style.width === '0px')) {
                    panel.style.width = '0px'
                    panel.style.opacity = '0'
                    panel.style.marginLeft = '0px'
                }

                this.controls = animate(
                    panel,
                    {
                        width: open ? WIDTH : 0,
                        opacity: open ? 1 : 0,
                        x: open ? 0 : 20,
                        marginLeft: open ? GAP : 0,
                    },
                    {
                        type: 'spring',
                        stiffness: 260,
                        damping: 28,
                        mass: 0.75,
                    },
                )

                return
            }

            panel.style.width = '100%'
            panel.style.marginLeft = '0px'
            panel.style.transform = 'none'

            if (open) {
                panel.style.height = 'auto'
                const height = panel.scrollHeight
                panel.style.height = '0px'
                panel.style.opacity = '0'
                this.controls = animate(
                    panel,
                    { height, opacity: 1 },
                    {
                        type: 'spring',
                        stiffness: 240,
                        damping: 28,
                        onComplete: () => {
                            panel.style.height = 'auto'
                        },
                    },
                )
            } else {
                const height = panel.getBoundingClientRect().height || panel.scrollHeight
                panel.style.height = `${height}px`
                this.controls = animate(
                    panel,
                    { height: 0, opacity: 0 },
                    { type: 'spring', stiffness: 260, damping: 30 },
                )
            }
        },

        snap(panel, open, desktop) {
            if (desktop) {
                panel.style.width = open ? `${WIDTH}px` : '0px'
                panel.style.marginLeft = open ? `${GAP}px` : '0px'
                panel.style.transform = open ? 'translateX(0px)' : 'translateX(20px)'
                panel.style.height = 'auto'
            } else {
                panel.style.width = '100%'
                panel.style.marginLeft = '0px'
                panel.style.transform = 'none'
                panel.style.height = open ? 'auto' : '0px'
            }

            panel.style.opacity = open ? '1' : '0'
        },
    }
}
