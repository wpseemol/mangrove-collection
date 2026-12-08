import { useState } from 'react'

import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Label } from '@/components/ui/label'
import {
  defaultTablePrintColumns,
  loadTablePrintColumns,
  openPrint,
  TABLE_PRINT_COLUMNS,
  type TablePrintColumn,
} from '@/lib/orders'

type TablePrintDialogProps = {
  open: boolean
  onOpenChange: (open: boolean) => void
  orderIds: number[]
}

export function TablePrintDialog({ open, onOpenChange, orderIds }: TablePrintDialogProps) {
  const [cols, setCols] = useState<TablePrintColumn[]>(defaultTablePrintColumns)
  const [wasOpen, setWasOpen] = useState(open)

  if (open !== wasOpen) {
    setWasOpen(open)
    if (open) {
      setCols(loadTablePrintColumns())
    }
  }

  const toggle = (key: TablePrintColumn, on: boolean) => {
    setCols((current) => {
      if (on) {
        return TABLE_PRINT_COLUMNS.map((column) => column.key).filter((column) => current.includes(column) || column === key)
      }
      return current.filter((column) => column !== key)
    })
  }

  const print = () => {
    if (!orderIds.length || !cols.length) {
      return
    }
    openPrint(orderIds, 'table', cols)
    onOpenChange(false)
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md" showCloseButton>
        <DialogHeader>
          <DialogTitle>Print order table</DialogTitle>
          <DialogDescription>
            Choose which columns to include for {orderIds.length} selected order{orderIds.length === 1 ? '' : 's'}. Order ID,
            products, location and phone are on by default.
          </DialogDescription>
        </DialogHeader>

        <div className="grid max-h-72 gap-2 overflow-y-auto py-1">
          {TABLE_PRINT_COLUMNS.map((column) => {
            const checked = cols.includes(column.key)
            const id = `table-print-col-${column.key}`

            return (
              <Label
                key={column.key}
                htmlFor={id}
                className="flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2.5 font-normal hover:bg-muted/50"
              >
                <Checkbox id={id} checked={checked} onCheckedChange={(value) => toggle(column.key, value === true)} />
                <span className="flex-1">{column.label}</span>
                {column.defaultOn && <span className="text-[11px] text-muted-foreground">Default</span>}
              </Label>
            )
          })}
        </div>

        <div className="flex flex-wrap gap-2">
          <Button
            type="button"
            size="sm"
            variant="outline"
            onClick={() => setCols(TABLE_PRINT_COLUMNS.map((column) => column.key))}
          >
            Select all
          </Button>
          <Button type="button" size="sm" variant="ghost" onClick={() => setCols(defaultTablePrintColumns())}>
            Reset defaults
          </Button>
        </div>

        <DialogFooter>
          <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
            Cancel
          </Button>
          <Button type="button" disabled={!cols.length || !orderIds.length} onClick={print}>
            Print table
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
