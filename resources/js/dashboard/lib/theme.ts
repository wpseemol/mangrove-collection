import { useAppDispatch, useAppSelector } from '@/stores/hooks'
import { selectTheme, setTheme, type Theme, toggleTheme } from '@/stores/theme'

export type { Theme }

export function useTheme() {
  const dispatch = useAppDispatch()
  const theme = useAppSelector(selectTheme)

  return {
    theme,
    setTheme: (next: Theme) => dispatch(setTheme(next)),
    toggleTheme: () => dispatch(toggleTheme()),
  }
}
