import { ChevronDown, Eye, EyeOff, LockKeyhole } from 'lucide-react'
import { useEffect, useMemo, useState } from 'react'

import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { cn } from '@/lib/utils'

import type { Draft, DraftValue, Errors } from './draft'
import { RevealSecretDialog } from './reveal-secret-dialog'
import type { CardDef, FieldDef } from './sections'
import { SettingField } from './setting-field'

const SECRET_MASK = '********'
const CREDENTIAL_UNLOCK_SECONDS = 60

/** True only when the server already has credential values — empty first-time forms stay editable. */
function hasSavedCredentials(card: CardDef, initial: Draft): boolean {
  if (!card.lockCredentials) {
    return false
  }

  return card.fields.some((field) => {
    if (!field.credential) {
      return false
    }

    const value = String(initial[field.key] ?? '').trim()

    if (!value) {
      return false
    }

    // Secrets only count as saved when the API returned the mask (never treat in-progress typing as saved).
    if (field.kind === 'secret') {
      return value === SECRET_MASK
    }

    // Defaults like mail port 587 are always present and must not force the lock.
    if (field.kind === 'number') {
      return false
    }

    return true
  })
}

function openFields(card: CardDef): FieldDef[] {
  return card.fields.filter((field) => !field.credential)
}

function credentialFields(card: CardDef): FieldDef[] {
  return card.fields.filter((field) => field.credential)
}

export function SettingsCard({
  card,
  draft,
  initial,
  errors,
  onChange,
}: {
  card: CardDef
  draft: Draft
  initial: Draft
  errors: Errors
  onChange: (key: string, value: DraftValue) => void
}) {
  const saved = useMemo(() => hasSavedCredentials(card, initial), [card, initial])
  const [open, setOpen] = useState(() => !card.collapsible || Boolean(card.defaultOpen))
  const [unlocked, setUnlocked] = useState(false)
  const [asking, setAsking] = useState(false)
  const [revealedSecret, setRevealedSecret] = useState<string | null>(null)
  const [credentialsEpoch, setCredentialsEpoch] = useState(initial)

  // After a save that stores credentials, fold them away again (adjust state while rendering).
  if (initial !== credentialsEpoch) {
    setCredentialsEpoch(initial)
    if (saved) {
      setUnlocked(false)
      setRevealedSecret(null)
    }
  }

  const visibleFields = useMemo(() => openFields(card), [card])
  const lockedFields = useMemo(() => credentialFields(card), [card])
  const secretField = useMemo(() => card.fields.find((field) => field.kind === 'secret'), [card.fields])

  useEffect(() => {
    if (!saved || !unlocked) {
      return
    }

    const timer = window.setTimeout(() => {
      setUnlocked(false)
      setRevealedSecret(null)
    }, CREDENTIAL_UNLOCK_SECONDS * 1000)

    return () => window.clearTimeout(timer)
  }, [saved, unlocked])

  const lock = () => {
    setUnlocked(false)
    setRevealedSecret(null)
  }

  const showCredentials = !saved || unlocked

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
          {visibleFields.map((field) => (
            <SettingField key={field.key} field={field} value={draft[field.key]} errors={errors} onChange={(value) => onChange(field.key, value)} />
          ))}

          {lockedFields.length > 0 &&
            (showCredentials ? (
              <>
                {lockedFields.map((field) => (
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
                {saved && (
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
                    <p className="text-xs text-muted-foreground">Enter your admin password to view or edit the saved credentials.</p>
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
          description="Confirm your account password to view and edit saved credentials. They hide again after a minute."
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
