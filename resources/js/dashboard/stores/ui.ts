import { createSlice, type PayloadAction } from '@reduxjs/toolkit'

import type { BlogView } from '@/lib/blog'

export const UI_STORAGE_KEY = 'mc-dashboard-ui'

type UiState = {
  /** Desktop sidebar expanded (true) or collapsed to icons. The mobile sheet is not persisted. */
  sidebarOpen: boolean
  blogView: BlogView
}

const defaults: UiState = { sidebarOpen: true, blogView: 'grid' }

function loadUi(): UiState {
  try {
    const saved = JSON.parse(localStorage.getItem(UI_STORAGE_KEY) ?? '{}') as Partial<UiState>
    return {
      sidebarOpen: typeof saved.sidebarOpen === 'boolean' ? saved.sidebarOpen : defaults.sidebarOpen,
      blogView: saved.blogView === 'list' ? 'list' : defaults.blogView,
    }
  } catch {
    return defaults
  }
}

export const uiSlice = createSlice({
  name: 'ui',
  initialState: loadUi,
  reducers: {
    setSidebarOpen(state, action: PayloadAction<boolean>) {
      state.sidebarOpen = action.payload
    },
    setBlogView(state, action: PayloadAction<BlogView>) {
      state.blogView = action.payload
    },
  },
  selectors: {
    selectSidebarOpen: (state) => state.sidebarOpen,
    selectBlogView: (state) => state.blogView,
  },
})

export const { setSidebarOpen, setBlogView } = uiSlice.actions
export const { selectSidebarOpen, selectBlogView } = uiSlice.selectors
