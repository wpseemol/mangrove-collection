import { ChevronDown, Eye, EyeOff, LockKeyhole } from 'lucide-react'
import { useEffect, useMemo, useState } from 'react'

import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { cn } from '@/lib/utils'

import type { Draft, DraftValue, Errors } from './draft'
import { RevealSecretDialog } from './reveal-secret-dialog'
import type { CardDef } from './sections'
import { SettingField } from './setting-field'

const CREDENTIAL_UNLOCK_SECONDS = 60

export function SettingsCard({
  card,
  draft,
  errors,
  onChange,
}: {
  card: CardDef
  draft: Draft
  errors: Errors
  onChange: (key: string, value: DraftValue) => void
}) {
  const [open, setOpen] = useState(() => !card.collapsible || Boolean(card.defaultOpen))
  const [unlocked, setUnlocked] = useState(() => !card.lockCredentials)
  const [asking, setAsking] = useState(false)
  const [revealedSecret, setRevealedSecret] = useState<string | null>(null)

  const switchFields = useMemo(() => card.fields.filter((field) => field.kind === 'switch'), [card.fields])
  const credentialFields = useMemo(() => card.fields.filter((field) => field.kind !== 'switch'), [card.fields])
  const secretField = useMemo(() => card.fields.find((field) => field.kind === 'secret'), [card.fields])

  useEffect(() => {
    if (!card.lockCredentials || !unlocked) {
      return
    }

    const timer = window.setTimeout(() => {
      setUnlocked(false)
      setRevealedSecret(null)
    }, CREDENTIAL_UNLOCK_SECONDS * 1000)

    return () => window.clearTimeout(timer)
  }, [card.lockCredentials, unlocked])

  const lock = () => {
    setUnlocked(false)
    setRevealedSecret(null)
  }

  const showCredentials = card.lockCredentials ? unlocked : true

  return (
    <Card>
      <CardHeader className={card.collapsible ? 'border-b' : undefined}>
        {card.collapsible ? (
          <button type="button" onClick={() => setOpen((current) => !current)} className="flex w-full items-start gap-3 text-left" aria-expanded={open}>
            <span className="min-w-0 flex-1 space-y-1">
              <CardTitle>{card.title}</CardTitle>
              {card.description && <CardDescription className={cn(!open && 'line-clamp-2')}>{card.description}</CardDescription>}
            </span>
            <ChevronDown className={cn('mt-1 size-4 shrink-0 text-muted-foreground transition-transform', open && 'rotate-180')} aria-hidden />
          </button>
        ) : (
          <>
            <CardTitle>{card.title}</CardTitle>
            {card.description && <CardDescription>{card.description}</CardDescription>}
          </>
        )}
      </CardHeader>

      {open && (
        <CardContent className="grid gap-4 sm:grid-cols-2">
          {switchFields.map((field) => (
            <SettingField key={field.key} field={field} value={draft[field.key]} errors={errors} onChange={(value) => onChange(field.key, value)} />
          ))}

          {credentialFields.length > 0 &&
            (showCredentials ? (
              <>
                {credentialFields.map((field) => (
                  <SettingField
                    key={field.key}
                    field={field}
                    value={draft[field.key]}
                    errors={errors}
                    onChange={(value) => onChange(field.key, value)}
                    revealedSecret={field.kind === 'secret' ? revealedSecret : undefined}
                    onSecretHidden={() => setRevealedSecret(null)}
                  />
                ))}
                {card.lockCredentials && (
                  <div className="flex items-center justify-between gap-3 rounded-lg border bg-muted/40 p-3 sm:col-span-2">
                    <p className="text-xs text-muted-foreground">Credentials stay visible for {CREDENTIAL_UNLOCK_SECONDS} seconds, then hide again.</p>
                    <Button type="button" variant="outline" size="sm" onClick={lock}>
                      <EyeOff /> Hide credentials
                    </Button>
                  </div>
                )}
              </>
            ) : (
              <div className="flex flex-col gap-3 rounded-lg border border-dashed p-4 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex gap-3">
                  <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                    <LockKeyhole className="size-4" />
                  </span>
                  <div>
                    <p className="text-sm font-medium">Credentials hidden</p>
                    <p className="text-xs text-muted-foreground">Enter your admin password to view or edit Client ID, secret, and redirect URI.</p>
                  </div>
                </div>
                <Button type="button" variant="outline" size="sm" onClick={() => setAsking(true)} disabled={!secretField}>
                  <Eye /> Show credentials
                </Button>
              </div>
            ))}
        </CardContent>
      )}

      {secretField && (
        <RevealSecretDialog
          settingKey={secretField.key}
          label="credentials"
          open={asking}
          onOpenChange={setAsking}
          title="Show credentials"
          description="Confirm your account password to view and edit this provider's Client ID, secret, and redirect URI. They hide again after a minute."
          confirmLabel="Show credentials"
          onRevealed={(value) => {
            setRevealedSecret(value)
            setUnlocked(true)
          }}
        />
      )}
    </Card>
  )
}
