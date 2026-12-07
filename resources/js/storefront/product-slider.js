import carousel from './carousel'

/** Columns per row at each breakpoint; must match the page grid and the single-row slide widths. */
const COLUMN_QUERIES = [
  ['(min-width: 1280px)', 5],
  ['(min-width: 1024px)', 4],
  ['(min-width: 640px)', 3],
]

const currentColumns = () => COLUMN_QUERIES.find(([query]) => window.matchMedia(query).matches)?.[1] ?? 2

/**
 * Product row carousel for the home page. One row slides card by card. Several rows slide a page at a time,
 * and each page fills row by row like the regular product grid; the server renders pages for 5 columns and
 * the cards are regrouped here for the current breakpoint.
 *
 * <div x-data="productSlider({ rows: 2, autoplay: 5000 })">
 *   <div x-ref="viewport"><div x-ref="track">
 *     <div data-slider-page><div class="grid ...">...cards...</div></div>
 *   </div></div>
 * </div>
 */
export default function productSlider({ rows = 1, autoplay = 0, ...options } = {}) {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  const base = carousel({ ...options, autoplay: reducedMotion ? 0 : autoplay })
  let lists = []
  let onResize = null

  return {
    ...base,
    perPage: 0,

    init() {
      if (rows > 1) {
        this.paginate()
        onResize = () => this.paginate() && this.reInit()
        lists = COLUMN_QUERIES.map(([query]) => window.matchMedia(query))
        lists.forEach((list) => list.addEventListener('change', onResize))
      }

      base.init.call(this)
    },

    destroy() {
      lists.forEach((list) => list.removeEventListener('change', onResize))
      lists = []
      base.destroy.call(this)
    },

    /** Regroups the cards into pages of `columns × rows`; returns whether anything changed. */
    paginate() {
      const track = this.$refs.track
      const perPage = currentColumns() * rows
      const template = track.querySelector('[data-slider-page]')

      if (!template || perPage === this.perPage) {
        return false
      }

      const cards = [...track.querySelectorAll('[data-slider-page] > * > *')]
      const pages = []

      for (let i = 0; i < cards.length; i += perPage) {
        const page = template.cloneNode(false)
        const grid = template.firstElementChild.cloneNode(false)
        grid.append(...cards.slice(i, i + perPage))
        page.append(grid)
        pages.push(page)
      }

      track.replaceChildren(...pages)
      this.perPage = perPage

      return true
    },
  }
}
