import { Check, Copy } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { toast } from 'sonner'

import { cn } from '@/lib/utils'

type CopyableTextProps = {
  value: string
  label?: string
  className?: string
  stopPropagation?: boolean
  icon?: ReactNode
}

export function CopyableText({ value, label = 'Copy', className, stopPropagation = false, icon }: CopyableTextProps) {
  const [copied, setCopied] = useState(false)

  return (
    <button
      type="button"
      onClick={async (event) => {
        if (stopPropagation) {
          event.stopPropagation()
        }

        try {
          await navigator.clipboard.writeText(value)
          setCopied(true)
          window.setTimeout(() => setCopied(false), 1500)
        } catch {
          toast.error('Copy failed')
        }
      }}
      className={cn('group inline-flex items-center gap-1.5 text-left hover:text-primary', className)}
      title={label}
      aria-label={label}
    >
      {icon}
      <span className="min-w-0 break-all">{value}</span>
      {copied ? (
        <Check className="size-3.5 shrink-0 text-primary" />
      ) : (
        <Copy className="size-3.5 shrink-0 opacity-0 transition-opacity group-hover:opacity-60" />
      )}
    </button>
  )
}
