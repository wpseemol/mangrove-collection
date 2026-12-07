import { Outlet } from 'react-router'

import { AppSidebar } from '@/components/layout/app-sidebar'
import { SiteHeader } from '@/components/layout/site-header'
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar'
import { useAppDispatch, useAppSelector } from '@/stores/hooks'
import { selectSidebarOpen, setSidebarOpen } from '@/stores/ui'

export function DashboardLayout() {
  const dispatch = useAppDispatch()
  const sidebarOpen = useAppSelector(selectSidebarOpen)

  return (
    <SidebarProvider open={sidebarOpen} onOpenChange={(open) => dispatch(setSidebarOpen(open))}>
      <AppSidebar />
      <SidebarInset className="bg-surface">
        <SiteHeader />
        <div className="flex flex-1 flex-col gap-6 p-4 lg:p-6">
          <Outlet />
        </div>
      </SidebarInset>
    </SidebarProvider>
  )
}
