import { Fragment } from 'react'
import { Link, useLocation } from 'react-router'

import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb'
import { Separator } from '@/components/ui/separator'
import { SidebarTrigger } from '@/components/ui/sidebar'

import { ThemeToggle } from './theme-toggle'

type Crumb = { label: string; to?: string }

function crumbsFor(pathname: string): Crumb[] {
  if (pathname === '/') return [{ label: 'Dashboard' }]
  if (pathname === '/products') return [{ label: 'Products' }]
  if (pathname === '/products/new') return [{ label: 'Products', to: '/products' }, { label: 'Add product' }]
  if (/^\/products\/\d+\/edit$/.test(pathname)) return [{ label: 'Products', to: '/products' }, { label: 'Edit product' }]
  if (pathname === '/categories') return [{ label: 'Categories' }]
  if (pathname === '/orders') return [{ label: 'Orders' }]
  if (pathname === '/orders/new') return [{ label: 'Orders', to: '/orders' }, { label: 'New order' }]
  if (/^\/orders\/\d+$/.test(pathname)) return [{ label: 'Orders', to: '/orders' }, { label: 'Order details' }]
  if (pathname === '/blog') return [{ label: 'Blog' }]
  if (pathname === '/blog/new') return [{ label: 'Blog', to: '/blog' }, { label: 'New post' }]
  if (/^\/blog\/\d+\/edit$/.test(pathname)) return [{ label: 'Blog', to: '/blog' }, { label: 'Edit post' }]
  if (pathname === '/blog/categories') return [{ label: 'Blog', to: '/blog' }, { label: 'Categories' }]
  if (pathname === '/blog/comments') return [{ label: 'Blog', to: '/blog' }, { label: 'Comments' }]
  if (pathname === '/reviews') return [{ label: 'Reviews' }]
  if (pathname === '/payments') return [{ label: 'Payments' }]
  if (pathname === '/payment-accounts') return [{ label: 'Payments', to: '/payments' }, { label: 'Payment accounts' }]
  if (pathname === '/settings') return [{ label: 'Settings' }]
  return [{ label: 'Dashboard', to: '/' }]
}

export function SiteHeader() {
  const { pathname } = useLocation()
  const crumbs = crumbsFor(pathname)
  const current = crumbs[crumbs.length - 1]

  return (
    <header className="sticky top-0 z-10 flex h-14 shrink-0 items-center gap-2 border-b bg-background/95 px-3 backdrop-blur supports-backdrop-filter:bg-background/80 sm:px-4 lg:px-6">
      <SidebarTrigger className="-ml-1 shrink-0" />
      <Separator orientation="vertical" className="mx-1 hidden data-[orientation=vertical]:h-4 sm:block" />
      <Breadcrumb className="min-w-0 flex-1 overflow-hidden">
        <BreadcrumbList className="flex-nowrap">
          <BreadcrumbItem className="hidden md:block">
            <BreadcrumbLink asChild>
              <Link to="/">Admin</Link>
            </BreadcrumbLink>
          </BreadcrumbItem>
          {crumbs.map((crumb, index) => {
            const isLast = index === crumbs.length - 1
            const showOnMobile = isLast

            return (
              <Fragment key={`${crumb.label}-${index}`}>
                <BreadcrumbSeparator className="hidden md:block" />
                <BreadcrumbItem className={showOnMobile ? 'min-w-0' : 'hidden md:block'}>
                  {crumb.to && !isLast ? (
                    <BreadcrumbLink asChild>
                      <Link to={crumb.to}>{crumb.label}</Link>
                    </BreadcrumbLink>
                  ) : (
                    <BreadcrumbPage className="truncate">{current?.label ?? crumb.label}</BreadcrumbPage>
                  )}
                </BreadcrumbItem>
              </Fragment>
            )
          })}
        </BreadcrumbList>
      </Breadcrumb>
      <div className="ml-auto shrink-0">
        <ThemeToggle />
      </div>
    </header>
  )
}
