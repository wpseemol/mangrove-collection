import { CircleAlert, CircleCheck, Mail } from 'lucide-react'

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { cn } from '@/lib/utils'

import type { Draft } from './draft'

type State = { label: string; tone: 'on' | 'warn' | 'off'; detail: string }

function statusFor(draft: Draft): State {
  const mailer = String(draft.mail_mailer ?? 'log')
  const host = String(draft.mail_host ?? '').trim()
  const from = String(draft.mail_from_address ?? '').trim()
  const username = String(draft.mail_username ?? '').trim()
  const password = String(draft.mail_password ?? '').trim()

  if (mailer !== 'smtp') {
    return {
      label: 'Log only',
      tone: 'off',
      detail: 'Emails are written to the application log. Switch Delivery to SMTP and save host, from address and credentials to send real mail.',
    }
  }

  if (!host || !from) {
    return {
      label: 'Incomplete',
      tone: 'warn',
      detail: 'SMTP is selected. Add the host and from address (plus username/password if your provider needs them), then save.',
    }
  }

  if (!username || !password) {
    return {
      label: 'Needs credentials',
      tone: 'warn',
      detail: 'Host and from address are set. Most providers also need a username and password or app password — save those, then send a test.',
    }
  }

  return {
    label: 'Ready',
    tone: 'on',
    detail: 'SMTP credentials look complete. Save any unsaved changes, then send a test email to confirm delivery.',
  }
}

/** Live summary of whether outgoing email will actually send with the values currently in the form. */
export function MailStatus({ draft }: { draft: Draft }) {
  const state = statusFor(draft)

  return (
    <Card className="h-fit xl:sticky xl:top-20">
      <CardHeader>
        <CardTitle>Mail sender</CardTitle>
        <CardDescription>Only admins can change these credentials. Managers cannot open Settings.</CardDescription>
      </CardHeader>
      <CardContent className="space-y-3">
        <div className="flex items-center gap-3 rounded-lg border p-3">
          <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
            <Mail className="size-4" />
          </span>
          <span className="min-w-0 flex-1 text-sm font-medium">Outgoing email</span>
          <span
            className={cn(
              'rounded-full px-2 py-0.5 text-xs font-medium',
              state.tone === 'on' && 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
              state.tone === 'warn' && 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
              state.tone === 'off' && 'bg-muted text-muted-foreground',
            )}
          >
            {state.label}
          </span>
        </div>
        <p
          className={cn(
            'flex gap-2 rounded-lg p-3 text-xs',
            state.tone === 'on' && 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
            state.tone === 'warn' && 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
            state.tone === 'off' && 'bg-muted text-muted-foreground',
          )}
        >
          {state.tone === 'on' ? <CircleCheck className="mt-0.5 size-4 shrink-0" /> : <CircleAlert className="mt-0.5 size-4 shrink-0" />}
          {state.detail}
        </p>
      </CardContent>
    </Card>
  )
}
