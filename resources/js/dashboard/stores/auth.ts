import { createSlice, type PayloadAction } from '@reduxjs/toolkit'

import type { User } from '@/lib/types'

// Earlier builds kept a Bearer token in localStorage; remove it so it can't be read by scripts.
if (typeof window !== 'undefined') window.localStorage.removeItem('mc-dashboard-auth')

/**
 * In-memory only. The session itself is Laravel's HttpOnly cookie; this mirrors
 * the user returned by `/auth/session` so components can read it synchronously.
 */
type AuthState = {
  user: User | null
}

const initialState: AuthState = { user: null }

export const authSlice = createSlice({
  name: 'auth',
  initialState,
  reducers: {
    setUser(state, action: PayloadAction<User>) {
      state.user = action.payload
    },
    clearUser(state) {
      state.user = null
    },
  },
  selectors: {
    selectUser: (state) => state.user,
  },
})

export const { setUser, clearUser } = authSlice.actions
export const { selectUser } = authSlice.selectors
