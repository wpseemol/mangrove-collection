/**
 * Cart page layout: product table expands full width when nothing is selected;
 * order summary slides in beside it (desktop) or below (mobile) with Motion.
 *
 *   <div x-data="cartLayout(true)" data-has-selected="1">
 *     <div>products</div>
 *     <aside x-ref="summary">...</aside>
 *   </div>
 */
import { animate } from 'motion'

const DESKTOP = '(min-width: 1024px)'
const SUMMARY_WIDTH = 380
const GAP = 32

export default function cartLayout(initialSelected = false) {
    return {
        hasSelected: Boolean(initialSelected),
        controls: null,
        observer: null,
        media: null,

        init() {
            this.media = window.matchMedia(DESKTOP)
            this.apply(false)

            this.media.addEventListener('change', () => this.apply(false))

            this.observer = new MutationObserver(() => {
                const next = this.$el.dataset.hasSelected === '1' || this.$el.dataset.hasSelected === 'true'
                this.setSelected(next)
            })

            this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-has-selected'] })
        },

        destroy() {
            this.controls?.stop()
            this.observer?.disconnect()
        },

        setSelected(value) {
            const next = Boolean(value)

            if (next === this.hasSelected) {
                return
            }

            this.hasSelected = next
            this.apply(true)
        },

        apply(animated = true) {
            const panel = this.$refs.summary

            if (! panel) {
                return
            }

            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
            const desktop = this.media?.matches ?? window.matchMedia(DESKTOP).matches
            const open = this.hasSelected

            this.controls?.stop()

            if (! animated || reduced) {
                this.snap(panel, open, desktop)

                return
            }

            if (desktop) {
                this.controls = animate(
                    panel,
                    {
                        width: open ? SUMMARY_WIDTH : 0,
                        opacity: open ? 1 : 0,
                        x: open ? 0 : 24,
                        marginLeft: open ? GAP : 0,
                    },
                    {
                        type: 'spring',
                        stiffness: 220,
                        damping: 28,
                        mass: 0.85,
                    },
                )
            } else {
                if (open) {
                    panel.style.width = '100%'
                    panel.style.marginLeft = '0px'
                    panel.style.x = '0'
                    const height = panel.scrollHeight
                    panel.style.height = '0px'
                    panel.style.opacity = '0'
                    this.controls = animate(
                        panel,
                        { height, opacity: 1 },
                        {
                            type: 'spring',
                            stiffness: 200,
                            damping: 26,
                            mass: 0.9,
                            onComplete: () => {
                                panel.style.height = 'auto'
                            },
                        },
                    )
                } else {
                    const height = panel.scrollHeight
                    panel.style.height = `${height}px`
                    this.controls = animate(
                        panel,
                        { height: 0, opacity: 0 },
                        {
                            type: 'spring',
                            stiffness: 220,
                            damping: 30,
                            mass: 0.85,
                        },
                    )
                }
            }

            panel.style.pointerEvents = open ? 'auto' : 'none'
            panel.setAttribute('aria-hidden', open ? 'false' : 'true')
        },

        snap(panel, open, desktop) {
            if (desktop) {
                panel.style.width = open ? `${SUMMARY_WIDTH}px` : '0px'
                panel.style.marginLeft = open ? `${GAP}px` : '0px'
                panel.style.transform = open ? 'translateX(0px)' : 'translateX(24px)'
                panel.style.height = 'auto'
            } else {
                panel.style.width = '100%'
                panel.style.marginLeft = '0px'
                panel.style.transform = 'none'
                panel.style.height = open ? 'auto' : '0px'
            }

            panel.style.opacity = open ? '1' : '0'
            panel.style.pointerEvents = open ? 'auto' : 'none'
            panel.setAttribute('aria-hidden', open ? 'false' : 'true')
            panel.style.overflow = 'hidden'
            panel.style.flexShrink = '0'
        },
    }
}
