import { combineSlices, configureStore, createListenerMiddleware, isAnyOf } from '@reduxjs/toolkit'

import { authSlice } from './auth'
import { setTheme, THEME_STORAGE_KEY, themeSlice, toggleTheme } from './theme'
import { setBlogView, setSidebarOpen, UI_STORAGE_KEY, uiSlice } from './ui'

const rootReducer = combineSlices(authSlice, themeSlice, uiSlice)

const listener = createListenerMiddleware()

function persist(key: string, value: string) {
  try {
    localStorage.setItem(key, value)
  } catch {
    // Private mode: the choice just won't persist.
  }
}

listener.startListening({
  matcher: isAnyOf(setTheme, toggleTheme),
  effect: (_action, api) => {
    const { theme } = (api.getState() as RootState).theme
    document.documentElement.classList.toggle('dark', theme === 'dark')
    persist(THEME_STORAGE_KEY, theme)
  },
})

listener.startListening({
  matcher: isAnyOf(setSidebarOpen, setBlogView),
  effect: (_action, api) => persist(UI_STORAGE_KEY, JSON.stringify((api.getState() as RootState).ui)),
})

export const store = configureStore({
  reducer: rootReducer,
  middleware: (getDefault) => getDefault().prepend(listener.middleware),
})

export type RootState = ReturnType<typeof rootReducer>
export type AppDispatch = typeof store.dispatch
