import { Loader2, RefreshCw, ServerCrash } from 'lucide-react'
import { Navigate, Outlet, useLocation } from 'react-router'

import { Button } from '@/components/ui/button'
import { STOREFRONT_URL } from '@/lib/config'
import { useSession } from '@/lib/queries'
import { isStaff } from '@/lib/types'
import { useAppSelector } from '@/stores/hooks'
import { selectUser } from '@/stores/auth'

/** Checks the session cookie with `/auth/session` and keeps customers out of the dashboard. */
export function ProtectedRoute() {
  const location = useLocation()
  const { isPending, isError, refetch, isRefetching } = useSession()
  const user = useAppSelector(selectUser)

  if (isPending) {
    return (
      <div className="flex min-h-svh items-center justify-center">
        <Loader2 className="size-8 animate-spin text-primary" />
      </div>
    )
  }

  if (isError && !user) {
    return (
      <div className="flex min-h-svh flex-col items-center justify-center gap-3 p-6 text-center">
        <ServerCrash className="size-8 text-muted-foreground" />
        <p className="font-medium">Can't reach the Mangrove Collection API.</p>
        <p className="max-w-sm text-sm text-muted-foreground">Check your connection, or that the API server is running, then try again.</p>
        <Button variant="outline" onClick={() => refetch()} disabled={isRefetching}>
          <RefreshCw className={isRefetching ? 'animate-spin' : undefined} /> Try again
        </Button>
      </div>
    )
  }

  // Customer session on the shared cookie: send them to the storefront account, not staff login.
  if (user && !isStaff(user)) {
    window.location.replace(`${STOREFRONT_URL}/account`)

    return (
      <div className="flex min-h-svh items-center justify-center">
        <Loader2 className="size-8 animate-spin text-primary" />
      </div>
    )
  }

  // Signed out or session expired: staff sign-in.
  if (!isStaff(user)) {
    return <Navigate to="/login" replace state={{ from: location.pathname + location.search }} />
  }

  return <Outlet />
}
