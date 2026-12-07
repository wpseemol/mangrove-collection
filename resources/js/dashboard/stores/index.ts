import { combineSlices, configureStore, createListenerMiddleware, isAnyOf } from '@reduxjs/toolkit'

import { authSlice } from './auth'
import { setTheme, THEME_STORAGE_KEY, themeSlice, toggleTheme } from './theme'

const rootReducer = combineSlices(authSlice, themeSlice)

const listener = createListenerMiddleware()

listener.startListening({
  matcher: isAnyOf(setTheme, toggleTheme),
  effect: (_action, api) => {
    const { theme } = (api.getState() as RootState).theme
    document.documentElement.classList.toggle('dark', theme === 'dark')
    try {
      localStorage.setItem(THEME_STORAGE_KEY, theme)
    } catch {
      // Private mode: the choice just won't persist.
    }
  },
})

export const store = configureStore({
  reducer: rootReducer,
  middleware: (getDefault) => getDefault().prepend(listener.middleware),
})

export type RootState = ReturnType<typeof rootReducer>
export type AppDispatch = typeof store.dispatch
