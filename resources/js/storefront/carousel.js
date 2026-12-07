import EmblaCarousel from 'embla-carousel'
import Autoplay from 'embla-carousel-autoplay'

/**
 * Embla carousel as an Alpine component.
 *
 * <div x-data="carousel({ loop: true, autoplay: 5000 })">
 *   <div x-ref="viewport" class="overflow-hidden"><div class="flex">...slides...</div></div>
 *   <button @click="prev">‹</button> <button @click="next">›</button>
 *   <template x-for="(_, i) in snaps"><button @click="scrollTo(i)" :class="i === selected && 'active'"></button></template>
 * </div>
 */
export default function carousel({ autoplay = 0, ...options } = {}) {
  let embla = null

  return {
    selected: 0,
    snaps: [],
    canPrev: false,
    canNext: false,

    init() {
      const plugins = autoplay ? [Autoplay({ delay: autoplay, stopOnInteraction: false, stopOnMouseEnter: true })] : []
      embla = EmblaCarousel(this.$refs.viewport ?? this.$el, { align: 'start', ...options }, plugins)

      const sync = () => {
        this.selected = embla.selectedScrollSnap()
        this.snaps = embla.scrollSnapList()
        this.canPrev = embla.canScrollPrev()
        this.canNext = embla.canScrollNext()
      }

      embla.on('init', sync).on('select', sync).on('reInit', sync)
      sync()
    },

    destroy() {
      embla?.destroy()
      embla = null
    },

    prev() {
      embla?.scrollPrev()
    },

    next() {
      embla?.scrollNext()
    },

    scrollTo(index) {
      embla?.scrollTo(index)
    },

    /** Re-measure after slides were added, removed or regrouped; `newOptions` are merged into the current ones. */
    reInit(newOptions = {}) {
      embla?.reInit(newOptions)
    },
  }
}
