import { useQuery } from '@tanstack/react-query'
import { ArrowLeft, FileText, Loader2, Printer, Table2, Truck, X } from 'lucide-react'
import { useEffect, useMemo, useRef } from 'react'
import { Link, useSearchParams } from 'react-router'

import { Button } from '@/components/ui/button'
import { useIsMobile } from '@/hooks/use-mobile'
import { api, errorMessage } from '@/lib/api'
import { formatDate, formatPrice } from '@/lib/format'
import {
  ORDER_STATUS_LABEL,
  PAYMENT_METHOD_LABEL,
  PAYMENT_STATUS_LABEL,
  parseTablePrintColumns,
  TABLE_PRINT_COLUMNS,
  type PrintKind,
  type TablePrintColumn,
} from '@/lib/orders'
import { ordersQueryKey, usePublicSettings } from '@/lib/queries'
import type { Order } from '@/lib/types'
import { cn } from '@/lib/utils'

type Store = { name: string; logo: string | null; phone: string | null; email: string | null; address: string | null; website: string | null }

/** Nothing left to collect once paid; everything else is collected at the door. */
const amountToCollect = (order: Order) => (order.payment_status === 'paid' || order.payment_status === 'refunded' ? 0 : order.total)

const addressLine = (address: Order['shipping_address']) => [address.full_address, address.landmark, address.zone, address.city, address.region].filter(Boolean).join(', ')

const PRINT_KINDS: { value: PrintKind; label: string; short: string; icon: typeof FileText }[] = [
  { value: 'invoice', label: 'Invoice', short: 'invoice', icon: FileText },
  { value: 'delivery', label: 'Delivery', short: 'delivery slip', icon: Truck },
  { value: 'table', label: 'Table', short: 'table', icon: Table2 },
]

function printKindFromParam(value: string | null): PrintKind {
  if (value === 'delivery' || value === 'table') {
    return value
  }
  return 'invoice'
}

/** Phones often block auto print; coarse pointers / narrow viewports need a tap. */
function canAutoPrint(): boolean {
  if (typeof window === 'undefined') return false
  return !window.matchMedia('(max-width: 767px), (pointer: coarse)').matches
}

export function OrderPrintPage() {
  const [params, setParams] = useSearchParams()
  const isMobile = useIsMobile()
  const kind = printKindFromParam(params.get('type'))
  const colsParam = params.get('cols')
  const cols = useMemo(() => parseTablePrintColumns(colsParam), [colsParam])
  const ids = (params.get('ids') ?? '')
    .split(',')
    .map(Number)
    .filter((id) => Number.isInteger(id) && id > 0)

  const settings = usePublicSettings()
  const { data: orders, isPending, error } = useQuery({
    queryKey: [...ordersQueryKey, 'print', ids],
    queryFn: () => api<{ data: Order[] }>('/admin/orders/print', { query: { ids: ids.join(',') } }).then((r) => r.data),
    enabled: ids.length > 0,
  })

  const s = settings.data ?? {}
  const store: Store = {
    name: String(s.site_name || 'Mangrove Collection'),
    logo: (s.site_logo as string) || null,
    phone: (s.contact_phone as string) || null,
    email: (s.contact_email as string) || null,
    address: (s.contact_address as string) || null,
    website: window.location.host,
  }

  const printed = useRef(false)
  const ready = Boolean(orders && !settings.isPending)
  const kindMeta = PRINT_KINDS.find((item) => item.value === kind) ?? PRINT_KINDS[0]

  useEffect(() => {
    document.title = `${kind === 'invoice' ? 'Invoices' : kind === 'delivery' ? 'Delivery sheet' : 'Order table'} – ${store.name}`
    if (!ready || printed.current || !canAutoPrint()) return
    printed.current = true
    // Give images (logo, product thumbnails) a moment to load before the print dialog opens.
    const timer = setTimeout(() => window.print(), 600)
    return () => clearTimeout(timer)
  }, [ready, kind, store.name])

  const closeOrBack = () => {
    if (window.history.length > 1) {
      window.history.back()
      return
    }
    window.close()
  }

  return (
    <div className="min-h-svh bg-muted/40 text-black print:bg-white">
      <style>{`
        @page { size: A4; margin: 12mm; }
        @media print {
          html, body { background: #fff !important; }
          .print-scroll { overflow: visible !important; }
        }
      `}</style>

      <div className="sticky top-0 z-10 border-b bg-background text-foreground print:hidden">
        <div className="flex flex-wrap items-center gap-2 px-3 py-3 sm:px-4">
          <Button size="sm" variant="ghost" className="shrink-0" onClick={closeOrBack} aria-label="Back">
            {isMobile ? <ArrowLeft /> : <X />}
            <span className="hidden sm:inline">Close</span>
          </Button>
          <p className="mr-auto min-w-0 truncate text-sm">
            <span className="font-semibold">{ids.length}</span> order{ids.length === 1 ? '' : 's'}
          </p>
          <div className="flex rounded-md border p-0.5">
            {PRINT_KINDS.map((item) => (
              <Button
                key={item.value}
                size="sm"
                variant={kind === item.value ? 'secondary' : 'ghost'}
                className="px-2 sm:px-3"
                onClick={() => {
                  const next = new URLSearchParams(params)
                  next.set('type', item.value)
                  if (item.value === 'table' && !next.get('cols')) {
                    next.set('cols', cols.join(','))
                  }
                  setParams(next, { replace: true })
                }}
              >
                <item.icon />
                <span className="hidden sm:inline">{item.label}</span>
              </Button>
            ))}
          </div>
          <Button size="sm" className="hidden sm:inline-flex" onClick={() => window.print()} disabled={!ready}>
            <Printer /> Print
          </Button>
        </div>
        <div className="border-t px-3 py-2 sm:hidden">
          <Button className="w-full" onClick={() => window.print()} disabled={!ready}>
            <Printer />
            {ready ? `Print ${kindMeta.short}` : 'Preparing…'}
          </Button>
          <p className="mt-2 text-center text-[11px] text-muted-foreground">
            On a phone, choose your printer or “Save as PDF” in the system share sheet.
          </p>
        </div>
      </div>

      <div className="print-scroll mx-auto max-w-[210mm] overflow-x-auto px-3 py-4 sm:px-4 sm:py-6 print:max-w-none print:overflow-visible print:px-0 print:py-0">
        {!ids.length ? (
          <Message>
            No orders selected. Select orders on the Orders page and choose a print option.
            <Button asChild variant="outline" size="sm" className="mt-4">
              <Link to="/orders">Back to orders</Link>
            </Button>
          </Message>
        ) : error ? (
          <Message>{errorMessage(error)}</Message>
        ) : isPending || !orders ? (
          <Message>
            <Loader2 className="mx-auto mb-2 size-5 animate-spin" /> Preparing {ids.length} order{ids.length === 1 ? '' : 's'}…
          </Message>
        ) : kind === 'invoice' ? (
          orders.map((order) => <Invoice key={order.id} order={order} store={store} />)
        ) : kind === 'delivery' ? (
          <DeliverySheet orders={orders} store={store} />
        ) : (
          <OrdersTable orders={orders} store={store} cols={cols} />
        )}
      </div>
    </div>
  )
}

function Message({ children }: { children: React.ReactNode }) {
  return <div className="rounded-lg bg-white p-8 text-center text-sm text-neutral-600 shadow-sm sm:p-10">{children}</div>
}

function StoreHeader({ store, title, subtitle }: { store: Store; title: string; subtitle?: string }) {
  return (
    <header className="flex flex-col gap-4 border-b-2 border-neutral-900 pb-4 sm:flex-row sm:items-start sm:justify-between sm:gap-6 print:flex-row print:items-start print:justify-between print:gap-6">
      <div className="flex items-start gap-3">
        {store.logo && <img src={store.logo} alt="" className="h-12 w-auto max-w-32 object-contain sm:h-14 sm:max-w-40 print:h-14 print:max-w-40" />}
        <div className="min-w-0 text-xs leading-relaxed text-neutral-600">
          <p className="text-base font-bold text-neutral-900 sm:text-lg print:text-lg">{store.name}</p>
          {store.address && <p className="max-w-72 wrap-break-word">{store.address}</p>}
          <p className="wrap-break-word">{[store.phone, store.email, store.website].filter(Boolean).join(' · ')}</p>
        </div>
      </div>
      <div className="sm:text-right print:text-right">
        <p className="text-xl font-bold tracking-wide text-neutral-900 uppercase sm:text-2xl print:text-2xl">{title}</p>
        {subtitle && <p className="mt-1 text-xs text-neutral-600">{subtitle}</p>}
      </div>
    </header>
  )
}

function Invoice({ order, store }: { order: Order; store: Store }) {
  const due = amountToCollect(order)
  const address = order.shipping_address

  return (
    <article className="mb-6 break-after-page bg-white p-4 text-sm shadow-sm last:mb-0 sm:p-8 print:mb-0 print:p-0 print:shadow-none">
      <StoreHeader store={store} title="Invoice" subtitle={`Printed ${formatDate(new Date().toISOString())}`} />

      <section className="grid grid-cols-1 gap-4 py-5 sm:grid-cols-3 sm:gap-6 print:grid-cols-3 print:gap-6">
        <div>
          <p className="mb-1 text-[11px] font-semibold tracking-wider text-neutral-500 uppercase">Invoice to</p>
          <p className="font-semibold">{order.customer.name}</p>
          <p>{order.customer.phone}</p>
          {order.customer.email && <p className="break-all">{order.customer.email}</p>}
        </div>
        <div>
          <p className="mb-1 text-[11px] font-semibold tracking-wider text-neutral-500 uppercase">Deliver to</p>
          <p className="font-semibold">{address.name}</p>
          <p>{address.phone}</p>
          <p className="text-neutral-700 wrap-break-word">{addressLine(address)}</p>
        </div>
        <dl className="space-y-1 sm:text-right print:text-right">
          <div>
            <dt className="inline text-neutral-500">Order no: </dt>
            <dd className="inline font-mono font-semibold">{order.order_number}</dd>
          </div>
          <div>
            <dt className="inline text-neutral-500">Date: </dt>
            <dd className="inline">{formatDate(order.created_at)}</dd>
          </div>
          <div>
            <dt className="inline text-neutral-500">Status: </dt>
            <dd className="inline">{ORDER_STATUS_LABEL[order.status]}</dd>
          </div>
          <div>
            <dt className="inline text-neutral-500">Payment: </dt>
            <dd className="inline">
              {PAYMENT_METHOD_LABEL[order.payment_method]} ({PAYMENT_STATUS_LABEL[order.payment_status]})
            </dd>
          </div>
        </dl>
      </section>

      <div className="overflow-x-auto print:overflow-visible">
        <table className="w-full min-w-[28rem] border-collapse print:min-w-0">
          <thead>
            <tr className="bg-neutral-100 text-left text-[11px] tracking-wider text-neutral-600 uppercase print:bg-neutral-100">
              <th className="w-10 px-2 py-2 sm:px-3 print:px-3">#</th>
              <th className="px-2 py-2 sm:px-3 print:px-3">Product</th>
              <th className="px-2 py-2 text-right sm:px-3 print:px-3">Unit price</th>
              <th className="px-2 py-2 text-right sm:px-3 print:px-3">Qty</th>
              <th className="px-2 py-2 text-right sm:px-3 print:px-3">Amount</th>
            </tr>
          </thead>
          <tbody>
            {order.items?.map((item, index) => (
              <tr key={item.id} className="border-b border-neutral-200">
                <td className="px-2 py-2 text-neutral-500 sm:px-3 print:px-3">{index + 1}</td>
                <td className="px-2 py-2 sm:px-3 print:px-3">
                  <p className="font-medium">{item.product_name}</p>
                  {item.variant_title && <p className="text-xs text-neutral-500">{item.variant_title}</p>}
                </td>
                <td className="px-2 py-2 text-right whitespace-nowrap tabular-nums sm:px-3 print:px-3">{formatPrice(item.unit_price, order.currency)}</td>
                <td className="px-2 py-2 text-right tabular-nums sm:px-3 print:px-3">{item.quantity}</td>
                <td className="px-2 py-2 text-right font-medium whitespace-nowrap tabular-nums sm:px-3 print:px-3">{formatPrice(item.line_total, order.currency)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <section className="mt-4 flex flex-col justify-between gap-6 sm:flex-row sm:gap-8 print:flex-row print:gap-8">
        <div className="max-w-sm text-xs text-neutral-600">
          {order.customer_note && (
            <>
              <p className="mb-1 font-semibold text-neutral-800">Customer note</p>
              <p className="whitespace-pre-line">{order.customer_note}</p>
            </>
          )}
        </div>
        <dl className="w-full space-y-1.5 tabular-nums sm:w-64 print:w-64">
          <TotalRow label="Subtotal" value={formatPrice(order.subtotal, order.currency)} />
          <TotalRow label={`Delivery${order.shipping_method ? ` (${order.shipping_method})` : ''}`} value={order.shipping_cost > 0 ? formatPrice(order.shipping_cost, order.currency) : 'Free'} />
          {order.discount > 0 && <TotalRow label="Discount" value={`− ${formatPrice(order.discount, order.currency)}`} />}
          <div className="flex justify-between border-t-2 border-neutral-900 pt-2 text-base font-bold">
            <dt>Total</dt>
            <dd>{formatPrice(order.total, order.currency)}</dd>
          </div>
          <div className={cn('flex justify-between rounded px-2 py-1.5 font-semibold', due > 0 ? 'bg-neutral-900 text-white print:bg-neutral-900' : 'bg-neutral-100')}>
            <dt>{due > 0 ? 'Amount to collect' : 'Paid'}</dt>
            <dd>{formatPrice(due > 0 ? due : order.total, order.currency)}</dd>
          </div>
        </dl>
      </section>

      <footer className="mt-10 flex flex-col items-stretch justify-between gap-6 border-t border-dashed border-neutral-300 pt-4 text-xs text-neutral-500 sm:flex-row sm:items-end print:flex-row print:items-end">
        <p>Thank you for shopping with {store.name}!</p>
        <p className="w-full border-t border-neutral-400 pt-1 text-center sm:w-44 print:w-44">Authorised signature</p>
      </footer>
    </article>
  )
}

function TotalRow({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex justify-between gap-4 text-neutral-700">
      <dt>{label}</dt>
      <dd className="text-neutral-900">{value}</dd>
    </div>
  )
}

function DeliverySheet({ orders, store }: { orders: Order[]; store: Store }) {
  const currency = orders[0]?.currency ?? 'BDT'
  const totalToCollect = orders.reduce((sum, order) => sum + amountToCollect(order), 0)
  const totalItems = orders.reduce((sum, order) => sum + (order.items?.reduce((n, item) => n + item.quantity, 0) ?? 0), 0)

  return (
    <>
      <article className="mb-6 break-after-page bg-white p-4 text-xs shadow-sm sm:p-8 print:mb-0 print:p-0 print:shadow-none">
        <StoreHeader store={store} title="Delivery sheet" subtitle={`${formatDate(new Date().toISOString())} · ${orders.length} parcels`} />

        <div className="grid grid-cols-1 gap-3 py-4 text-sm sm:grid-cols-3 sm:gap-6 print:grid-cols-3 print:gap-6">
          <p>
            Delivery person: <span className="mt-1 inline-block w-full max-w-40 border-b border-neutral-400 sm:mt-0" />
          </p>
          <p>
            Phone: <span className="mt-1 inline-block w-full max-w-32 border-b border-neutral-400 sm:mt-0" />
          </p>
          <p className="sm:text-right print:text-right">
            Cash to collect: <span className="text-base font-bold tabular-nums">{formatPrice(totalToCollect, currency)}</span>
          </p>
        </div>

        <div className="overflow-x-auto print:overflow-visible">
          <table className="w-full min-w-[40rem] border-collapse print:min-w-0">
            <thead>
              <tr className="bg-neutral-100 text-left text-[10px] tracking-wider text-neutral-600 uppercase">
                <th className="border border-neutral-300 px-2 py-1.5">#</th>
                <th className="border border-neutral-300 px-2 py-1.5">Order</th>
                <th className="border border-neutral-300 px-2 py-1.5">Customer &amp; address</th>
                <th className="border border-neutral-300 px-2 py-1.5">Items</th>
                <th className="border border-neutral-300 px-2 py-1.5 text-right">Collect</th>
                <th className="w-24 border border-neutral-300 px-2 py-1.5">Signature</th>
              </tr>
            </thead>
            <tbody>
              {orders.map((order, index) => (
                <tr key={order.id} className="break-inside-avoid align-top">
                  <td className="border border-neutral-300 px-2 py-2 text-neutral-500">{index + 1}</td>
                  <td className="border border-neutral-300 px-2 py-2">
                    <p className="font-mono font-semibold">{order.order_number}</p>
                    <p className="text-neutral-500">{PAYMENT_METHOD_LABEL[order.payment_method]}</p>
                  </td>
                  <td className="border border-neutral-300 px-2 py-2">
                    <p className="font-semibold">
                      {order.shipping_address.name} · {order.shipping_address.phone}
                    </p>
                    <p className="text-neutral-700">{addressLine(order.shipping_address)}</p>
                  </td>
                  <td className="border border-neutral-300 px-2 py-2">
                    {order.items?.map((item) => (
                      <p key={item.id}>
                        {item.quantity} × {item.product_name}
                        {item.variant_title ? ` (${item.variant_title})` : ''}
                      </p>
                    ))}
                  </td>
                  <td className="border border-neutral-300 px-2 py-2 text-right font-semibold whitespace-nowrap tabular-nums">
                    {amountToCollect(order) > 0 ? formatPrice(amountToCollect(order), order.currency) : 'Paid'}
                  </td>
                  <td className="border border-neutral-300 px-2 py-2" />
                </tr>
              ))}
            </tbody>
            <tfoot>
              <tr className="bg-neutral-100 font-semibold">
                <td colSpan={3} className="border border-neutral-300 px-2 py-2 text-right">
                  Total ({totalItems} items)
                </td>
                <td className="border border-neutral-300 px-2 py-2" />
                <td className="border border-neutral-300 px-2 py-2 text-right whitespace-nowrap tabular-nums">{formatPrice(totalToCollect, currency)}</td>
                <td className="border border-neutral-300 px-2 py-2" />
              </tr>
            </tfoot>
          </table>
        </div>

        <div className="mt-12 grid grid-cols-1 gap-8 text-center text-neutral-600 sm:grid-cols-3 sm:gap-10 print:grid-cols-3 print:gap-10">
          <p className="border-t border-neutral-400 pt-1">Handed over by</p>
          <p className="border-t border-neutral-400 pt-1">Received by (delivery person)</p>
          <p className="border-t border-neutral-400 pt-1">Cash returned &amp; checked by</p>
        </div>
      </article>

      <section className="grid grid-cols-1 gap-0 bg-white shadow-sm sm:grid-cols-2 print:grid-cols-2 print:shadow-none">
        {orders.map((order) => (
          <DeliverySlip key={order.id} order={order} store={store} />
        ))}
      </section>
    </>
  )
}

/** Labels to cut out and tape onto each parcel. One per row on phones; two-up when printing. */
function DeliverySlip({ order, store }: { order: Order; store: Store }) {
  const due = amountToCollect(order)
  return (
    <div className="break-inside-avoid border border-dashed border-neutral-400 p-4 text-xs">
      <div className="flex items-center justify-between gap-2 border-b border-neutral-300 pb-2">
        <p className="min-w-0 truncate font-bold">{store.name}</p>
        <p className="shrink-0 font-mono font-semibold">{order.order_number}</p>
      </div>
      <div className="py-2">
        <p className="text-[10px] font-semibold tracking-wider text-neutral-500 uppercase">Deliver to</p>
        <p className="text-sm font-bold">{order.shipping_address.name}</p>
        <p className="text-sm font-semibold">{order.shipping_address.phone}</p>
        <p className="text-neutral-700 wrap-break-word">{addressLine(order.shipping_address)}</p>
      </div>
      <p className="text-neutral-600 wrap-break-word">{order.items?.map((item) => `${item.quantity}× ${item.product_name}`).join(', ')}</p>
      <div className="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-neutral-300 pt-2">
        <p className="text-neutral-500">{store.phone ? `Sender: ${store.phone}` : formatDate(order.created_at)}</p>
        <p className={cn('rounded px-2 py-1 text-sm font-bold', due > 0 ? 'bg-neutral-900 text-white' : 'bg-neutral-100')}>
          {due > 0 ? `COLLECT ${formatPrice(due, order.currency)}` : 'PAID'}
        </p>
      </div>
    </div>
  )
}

function productsLine(order: Order): string {
  if (!order.items?.length) {
    return '—'
  }

  return order.items
    .map((item) => `${item.quantity} × ${item.product_name}${item.variant_title ? ` (${item.variant_title})` : ''}`)
    .join(', ')
}

function tableCellValue(order: Order, column: TablePrintColumn): string {
  switch (column) {
    case 'order_number':
      return order.order_number
    case 'products':
      return productsLine(order)
    case 'location':
      return addressLine(order.shipping_address) || '—'
    case 'phone':
      return order.shipping_address.phone || order.customer.phone || '—'
    case 'customer_name':
      return order.shipping_address.name || order.customer.name || '—'
    case 'status':
      return ORDER_STATUS_LABEL[order.status]
    case 'payment':
      return `${PAYMENT_METHOD_LABEL[order.payment_method]} (${PAYMENT_STATUS_LABEL[order.payment_status]})`
    case 'total':
      return formatPrice(order.total, order.currency)
    case 'collect': {
      const due = amountToCollect(order)
      return due > 0 ? formatPrice(due, order.currency) : 'Paid'
    }
    case 'note':
      return order.customer_note?.trim() || '—'
    case 'date':
      return formatDate(order.created_at)
  }
}

function OrdersTable({ orders, store, cols }: { orders: Order[]; store: Store; cols: TablePrintColumn[] }) {
  const columns = TABLE_PRINT_COLUMNS.filter((column) => cols.includes(column.key))

  return (
    <article className="mb-6 bg-white p-4 text-xs shadow-sm sm:p-8 print:mb-0 print:p-0 print:shadow-none">
      <StoreHeader store={store} title="Order table" subtitle={`${formatDate(new Date().toISOString())} · ${orders.length} order${orders.length === 1 ? '' : 's'}`} />

      <div className="mt-4 overflow-x-auto print:overflow-visible">
        <table className="w-full min-w-[36rem] border-collapse print:min-w-0">
          <thead>
            <tr className="bg-neutral-100 text-left text-[10px] tracking-wider text-neutral-600 uppercase">
              <th className="border border-neutral-300 px-2 py-1.5">#</th>
              {columns.map((column) => (
                <th key={column.key} className="border border-neutral-300 px-2 py-1.5">
                  {column.label}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {orders.map((order, index) => (
              <tr key={order.id} className="break-inside-avoid align-top">
                <td className="border border-neutral-300 px-2 py-2 text-neutral-500">{index + 1}</td>
                {columns.map((column) => (
                  <td
                    key={column.key}
                    className={cn(
                      'border border-neutral-300 px-2 py-2 wrap-break-word',
                      (column.key === 'order_number' || column.key === 'phone') && 'font-mono font-semibold whitespace-nowrap',
                      (column.key === 'total' || column.key === 'collect') && 'text-right font-semibold whitespace-nowrap tabular-nums',
                    )}
                  >
                    {tableCellValue(order, column.key)}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </article>
  )
}
