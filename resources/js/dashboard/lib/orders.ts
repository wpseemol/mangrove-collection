import { useMutation, useQueryClient } from '@tanstack/react-query'

import { api } from '@/lib/api'
import { DASHBOARD_BASENAME } from '@/lib/config'
import { ordersQueryKey, paymentsQueryKey } from '@/lib/queries'
import { TONES } from '@/lib/tones'
import type { Order, OrderStatus, PaymentMethod, PaymentStatus } from '@/lib/types'

export const ORDER_STATUSES: OrderStatus[] = ['pending', 'processing', 'shipped', 'delivered', 'cancelled']

export const ORDER_STATUS_LABEL: Record<OrderStatus, string> = {
  pending: 'Pending',
  processing: 'Processing',
  shipped: 'Shipped',
  delivered: 'Delivered',
  cancelled: 'Cancelled',
}

/** The usual forward move from each status, offered as a one-click action. */
export const NEXT_STEP: Partial<Record<OrderStatus, { status: OrderStatus; label: string }>> = {
  pending: { status: 'processing', label: 'Start processing' },
  processing: { status: 'shipped', label: 'Mark shipped' },
  shipped: { status: 'delivered', label: 'Mark delivered' },
}

export const PAYMENT_STATUSES: PaymentStatus[] = ['pending', 'verifying', 'paid', 'failed', 'refunded']

export const PAYMENT_STATUS_LABEL: Record<PaymentStatus, string> = {
  pending: 'Unpaid',
  verifying: 'Verifying',
  paid: 'Paid',
  failed: 'Failed',
  refunded: 'Refunded',
}

export const PAYMENT_STATUS_TONE: Record<PaymentStatus, string> = {
  pending: TONES.amber,
  verifying: TONES.sky,
  paid: TONES.green,
  failed: TONES.red,
  refunded: TONES.neutral,
}

export const PAYMENT_METHOD_LABEL: Record<PaymentMethod, string> = {
  cod: 'Cash on delivery',
  bkash: 'bKash',
  nagad: 'Nagad',
  rocket: 'Rocket',
}

export function statusToast(order: Order): string {
  if (order.status === 'delivered') {
    return order.payment_method === 'cod'
      ? `${order.order_number} delivered. Cash on delivery recorded as paid, and the customer can now review it.`
      : `${order.order_number} delivered. The customer can now review it.`
  }
  if (order.status === 'cancelled') return `${order.order_number} cancelled and its stock returned.`
  return `${order.order_number} is now ${ORDER_STATUS_LABEL[order.status].toLowerCase()}.`
}

export type OrderUpdate = { status?: OrderStatus; payment_status?: PaymentStatus; admin_note?: string | null }

function useRefreshOrders() {
  const queryClient = useQueryClient()
  return () => {
    queryClient.invalidateQueries({ queryKey: [...ordersQueryKey, 'list'] })
    queryClient.invalidateQueries({ queryKey: [...ordersQueryKey, 'pending-count'] })
    queryClient.invalidateQueries({ queryKey: paymentsQueryKey })
    queryClient.invalidateQueries({ queryKey: ['admin', 'dashboard'] })
  }
}

export function useUpdateOrder() {
  const queryClient = useQueryClient()
  const refresh = useRefreshOrders()

  return useMutation({
    mutationFn: ({ id, ...body }: OrderUpdate & { id: number }) =>
      api<{ data: Order }>(`/admin/orders/${id}`, { method: 'PATCH', body }).then((r) => r.data),
    onSuccess: (order) => {
      queryClient.setQueryData([...ordersQueryKey, 'detail', order.id], order)
      refresh()
    },
  })
}

export function useBulkOrderStatus() {
  const refresh = useRefreshOrders()
  return useMutation({
    mutationFn: (body: { ids: number[]; status: OrderStatus }) =>
      api<{ data: { updated: number; skipped: number } }>('/admin/orders/bulk-status', { method: 'POST', body }).then((r) => r.data),
    onSuccess: refresh,
  })
}

/** Deleting puts the items back in stock without notifying the customer (for spam and duplicate orders). */
export function useDeleteOrders() {
  const queryClient = useQueryClient()
  const refresh = useRefreshOrders()
  return useMutation({
    mutationFn: (ids: number[]) =>
      ids.length === 1
        ? api(`/admin/orders/${ids[0]}`, { method: 'DELETE' }).then(() => ({ deleted: 1 }))
        : api<{ data: { deleted: number } }>('/admin/orders/bulk-delete', { method: 'POST', body: { ids } }).then((r) => r.data),
    onSuccess: (_result, ids) => {
      for (const id of ids) queryClient.removeQueries({ queryKey: [...ordersQueryKey, 'detail', id] })
      refresh()
    },
  })
}

export type PrintKind = 'invoice' | 'delivery' | 'table'

export type TablePrintColumn =
  | 'order_number'
  | 'products'
  | 'location'
  | 'phone'
  | 'customer_name'
  | 'status'
  | 'payment'
  | 'total'
  | 'collect'
  | 'note'
  | 'date'

export const TABLE_PRINT_COLUMNS: { key: TablePrintColumn; label: string; defaultOn: boolean }[] = [
  { key: 'order_number', label: 'Order ID', defaultOn: true },
  { key: 'products', label: 'Products', defaultOn: true },
  { key: 'location', label: 'Location', defaultOn: true },
  { key: 'phone', label: 'Phone', defaultOn: true },
  { key: 'customer_name', label: 'Customer name', defaultOn: false },
  { key: 'status', label: 'Status', defaultOn: false },
  { key: 'payment', label: 'Payment', defaultOn: false },
  { key: 'total', label: 'Total', defaultOn: false },
  { key: 'collect', label: 'Amount to collect', defaultOn: false },
  { key: 'note', label: 'Customer note', defaultOn: false },
  { key: 'date', label: 'Order date', defaultOn: false },
]

const TABLE_PRINT_COLUMN_KEYS = new Set(TABLE_PRINT_COLUMNS.map((column) => column.key))
const TABLE_PRINT_COLS_STORAGE_KEY = 'dashboard.orders.table-print-cols'

export function defaultTablePrintColumns(): TablePrintColumn[] {
  return TABLE_PRINT_COLUMNS.filter((column) => column.defaultOn).map((column) => column.key)
}

export function parseTablePrintColumns(value: string | null | undefined): TablePrintColumn[] {
  if (!value) {
    return defaultTablePrintColumns()
  }

  const cols = value
    .split(',')
    .map((part) => part.trim())
    .filter((part): part is TablePrintColumn => TABLE_PRINT_COLUMN_KEYS.has(part as TablePrintColumn))

  return cols.length > 0 ? cols : defaultTablePrintColumns()
}

export function loadTablePrintColumns(): TablePrintColumn[] {
  try {
    return parseTablePrintColumns(window.localStorage.getItem(TABLE_PRINT_COLS_STORAGE_KEY))
  } catch {
    return defaultTablePrintColumns()
  }
}

export function saveTablePrintColumns(cols: TablePrintColumn[]): void {
  const next = cols.filter((col) => TABLE_PRINT_COLUMN_KEYS.has(col))
  try {
    window.localStorage.setItem(TABLE_PRINT_COLS_STORAGE_KEY, (next.length ? next : defaultTablePrintColumns()).join(','))
  } catch {
    // Ignore private-mode / quota failures; print still works with the chosen columns.
  }
}

/** Opens printable invoices, a delivery sheet, or a custom table. Desktop uses a new tab; phones stay in the same tab. */
export function openPrint(ids: number[], kind: PrintKind, cols?: TablePrintColumn[]) {
  const params = new URLSearchParams({ type: kind, ids: ids.join(',') })

  if (kind === 'table') {
    const selected = cols?.length ? cols : loadTablePrintColumns()
    saveTablePrintColumns(selected)
    params.set('cols', selected.join(','))
  }

  const url = `${DASHBOARD_BASENAME}/orders/print?${params}`
  const preferSameTab = window.matchMedia('(max-width: 767px), (pointer: coarse)').matches

  if (preferSameTab) {
    window.location.assign(url)
    return
  }

  const tab = window.open(url, '_blank', 'noopener')
  if (!tab) {
    window.location.assign(url)
  }
}

export type StaffOrderInput = {
  items: { variant_id: number; quantity: number }[]
  shipping_method_id: number
  shipping_cost?: number | null
  discount?: number | null
  payment_method: PaymentMethod
  payment_status: PaymentStatus
  status: Exclude<OrderStatus, 'cancelled'>
  customer_note?: string | null
  admin_note?: string | null
  user_id?: number | null
  address: {
    name: string
    phone: string
    email?: string | null
    region?: string | null
    city?: string | null
    zone?: string | null
    landmark?: string | null
    full_address: string
  }
}

export function useCreateOrder() {
  const refresh = useRefreshOrders()
  return useMutation({
    mutationFn: (body: StaffOrderInput) => api<{ data: Order }>('/admin/orders', { method: 'POST', body }).then((r) => r.data),
    onSuccess: refresh,
  })
}
