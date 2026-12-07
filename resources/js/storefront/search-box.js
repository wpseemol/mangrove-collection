/**
 * Header search box (used by `App\Livewire\SearchBox`): typing, debounced server queries,
 * keyboard navigation through the suggestions and recent searches kept in this browser.
 */
const STORAGE_KEY = 'mc-recent-searches'
const RECENT_LIMIT = 6
const POPULAR_LIMIT = 6
const MIN_CHARS = 2
const DEBOUNCE_MS = 300

function readRecent() {
    try {
        const stored = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? '[]')
        return Array.isArray(stored) ? stored.filter((item) => typeof item === 'string').slice(0, RECENT_LIMIT) : []
    } catch {
        return []
    }
}

function writeRecent(items) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items))
    } catch {
        // Private mode or full storage: recent searches just aren't kept.
    }
}

export default function searchBox(shopUrl) {
    return {
        term: '',
        open: false,
        activeId: null,
        recent: readRecent(),
        /** Query the panel was last rendered for ('' = trending / all categories). */
        settled: '',
        requested: '',
        inflight: 0,
        timer: null,

        get typed() {
            return this.term.trim()
        },

        get idle() {
            return this.typed.length < MIN_CHARS
        },

        get pending() {
            return !this.idle && (this.typed !== this.settled || this.inflight > 0)
        },

        get stale() {
            return this.idle ? this.settled !== '' : this.pending
        },

        /** Typed enough to search, but the panel still shows the idle suggestions. */
        get awaitingResults() {
            return !this.idle && this.settled === ''
        },

        init() {
            this.$watch('term', () => this.schedule())
        },

        resultsHref() {
            return `${shopUrl}?q=${encodeURIComponent(this.typed)}`
        },

        footerHref() {
            return this.idle ? shopUrl : this.resultsHref()
        },

        show() {
            this.open = true

            if (!this.$wire.opened) {
                this.track(this.$wire.set('opened', true))
            }
        },

        close() {
            this.open = false
            this.activeId = null
        },

        schedule() {
            clearTimeout(this.timer)
            const value = this.idle ? '' : this.typed

            if (value === this.requested) {
                return
            }

            this.timer = setTimeout(() => this.send(value), value === '' ? 0 : DEBOUNCE_MS)
        },

        send(value) {
            this.requested = value
            this.track(this.$wire.set('query', value)).then(() => {
                if (this.requested === value) {
                    this.settled = value
                }
            })
        },

        track(request) {
            this.inflight++

            return Promise.resolve(request).finally(() => this.inflight--)
        },

        searchFor(value) {
            this.term = value
            this.activeId = null
            this.show()
            this.$refs.input.focus()
        },

        remember(term) {
            const value = term.trim()

            if (value.length < MIN_CHARS) {
                return
            }

            this.recent = [value, ...this.recent.filter((item) => item.toLowerCase() !== value.toLowerCase())].slice(0, RECENT_LIMIT)
            writeRecent(this.recent)
        },

        forget(term) {
            this.recent = this.recent.filter((item) => item !== term)
            writeRecent(this.recent)
        },

        clearRecent() {
            this.recent = []
            writeRecent(this.recent)
        },

        isRecent(item) {
            return this.recent.some((recent) => recent.toLowerCase() === item.toLowerCase())
        },

        visiblePopular() {
            let items

            try {
                items = JSON.parse(this.$refs.popular?.dataset.items ?? '[]')
            } catch {
                items = []
            }

            return items.filter((item) => !this.isRecent(item)).slice(0, POPULAR_LIMIT)
        },

        options() {
            return Array.from(this.$refs.panel?.querySelectorAll('[data-search-option]') ?? []).filter((el) => el.getClientRects().length > 0)
        },

        finish() {
            if (!this.idle) {
                this.remember(this.typed)
            }

            this.close()
        },

        go(href) {
            this.finish()
            window.Livewire.navigate(href)
        },

        submit() {
            const option = this.open ? this.options().find((el) => el.id === this.activeId) : null
            this.go(option ? option.dataset.href : this.typed ? this.resultsHref() : shopUrl)
        },

        onKeydown(event) {
            if (event.key === 'Escape') {
                this.close()
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault()
                this.show()

                // -1 means "back in the input", so the cycle is input -> options -> input.
                const options = this.options()
                const current = options.findIndex((el) => el.id === this.activeId)
                let next = current + (event.key === 'ArrowDown' ? 1 : -1)

                if (next < -1) {
                    next = options.length - 1
                } else if (next >= options.length) {
                    next = -1
                }

                this.activeId = next === -1 ? null : options[next].id
                options[next]?.scrollIntoView({ block: 'nearest' })
            }
        },
    }
}
