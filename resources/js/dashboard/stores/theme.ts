import { createSlice, type PayloadAction } from '@reduxjs/toolkit'

export type Theme = 'light' | 'dark'

export const THEME_STORAGE_KEY = 'mc-dashboard-theme'

// The Blade shell applies the saved theme before first paint, so the <html> class is the source of truth at boot.
const initialTheme = (): Theme => (document.documentElement.classList.contains('dark') ? 'dark' : 'light')

export const themeSlice = createSlice({
  name: 'theme',
  initialState: { theme: initialTheme() },
  reducers: {
    setTheme(state, action: PayloadAction<Theme>) {
      state.theme = action.payload
    },
    toggleTheme(state) {
      state.theme = state.theme === 'dark' ? 'light' : 'dark'
    },
  },
  selectors: {
    selectTheme: (state) => state.theme,
  },
})

export const { setTheme, toggleTheme } = themeSlice.actions
export const { selectTheme } = themeSlice.selectors
