{{--
    Step-by-step "Send Money" instructions for a wallet account, plus the fields the customer fills in
    from the confirmation SMS. Binds to a Livewire array property `{model}` with keys
    account_id, sender_number and transaction_id; errors are read from the API keys
    payment_account_id, payment_sender_number and transaction_id.

      <x-payment.send-money-guide method="bkash" :accounts="$accounts" :amount="$total" model="wallet" :account-id="$wallet['account_id']" />
--}}
@props(['method', 'accounts' => [], 'amount' => 0, 'model' => 'wallet', 'accountId' => null, 'idPrefix' => 'wallet'])

@php
    use App\Support\Wallets;

    $wallet = Wallets::get($method);
    $account = collect($accounts)->firstWhere('id', (int) $accountId) ?? ($accounts[0] ?? null);
    $amountText = floor((float) $amount) == (float) $amount ? (string) (int) $amount : number_format((float) $amount, 2, '.', '');
@endphp

@if (! $account)
    <p class="text-sm text-muted-foreground">{{ $wallet['name'] }} is not available right now. Please choose another payment method.</p>
@else
    <div {{ $attributes->twMerge('space-y-5') }}>
        @if (count($accounts) > 1)
            <div class="space-y-2">
                <p class="text-sm font-medium text-foreground">Send to</p>
                <div role="radiogroup" class="grid w-full gap-2 sm:grid-cols-2">
                    @foreach ($accounts as $option)
                        <label
                            wire:key="{{ $idPrefix }}-account-{{ $option['id'] }}"
                            for="{{ $idPrefix }}-account-{{ $option['id'] }}"
                            @class([
                                'flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm leading-none font-normal select-none',
                                'border-primary bg-secondary/60' => $option['id'] === $account['id'],
                                'hover:border-primary/40' => $option['id'] !== $account['id'],
                            ])
                        >
                            <x-ui.radio
                                id="{{ $idPrefix }}-account-{{ $option['id'] }}"
                                name="{{ $idPrefix }}-account"
                                value="{{ $option['id'] }}"
                                wire:model.live="{{ $model }}.account_id"
                                :checked="$option['id'] === $account['id']"
                            />
                            <span class="font-mono text-sm text-foreground">{{ Wallets::formatNumber($option['account_number']) }}</span>
                            <span class="text-xs text-muted-foreground">{{ $option['action'] }}</span>
                        </label>
                    @endforeach
                </div>
                @error('payment_account_id')
                    <p class="text-xs text-destructive">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <ol class="space-y-3 text-sm">
            <x-payment.step n="1">
                Open the <strong>{{ $wallet['name'] }} app</strong> or dial <strong class="font-mono">{{ $wallet['dial'] }}</strong>
            </x-payment.step>
            <x-payment.step n="2">
                Choose <strong>&ldquo;{{ $account['action'] }}&rdquo;</strong>
            </x-payment.step>
            <x-payment.step n="3">
                <span class="flex flex-wrap items-center gap-2">
                    Enter our {{ $wallet['name'] }} number
                    <strong class="rounded-md bg-background px-2 py-0.5 font-mono text-base tracking-wide text-foreground ring-1 ring-border">
                        {{ Wallets::formatNumber($account['account_number']) }}
                    </strong>
                    <x-payment.copy-button :value="$account['account_number']" :label="$wallet['name'].' number'" wire:key="{{ $idPrefix }}-copy-{{ $account['id'] }}" />
                </span>
                @if ($account['account_name'])
                    <span class="mt-1 block text-xs text-muted-foreground">Account name: {{ $account['account_name'] }}</span>
                @endif
            </x-payment.step>
            <x-payment.step n="4">
                <span class="flex flex-wrap items-center gap-2">
                    Enter the exact amount
                    <strong class="rounded-md bg-background px-2 py-0.5 text-base text-primary ring-1 ring-border">{{ \App\Support\Site::price($amount) }}</strong>
                    <x-payment.copy-button :value="$amountText" label="amount" wire:key="{{ $idPrefix }}-copy-amount-{{ $amountText }}" />
                </span>
            </x-payment.step>
            <x-payment.step n="5">Confirm with your PIN. You will get an SMS with a Transaction ID (TrxID).</x-payment.step>
        </ol>

        @if ($account['instructions'])
            <p class="rounded-lg border border-dashed bg-background/60 px-4 py-3 text-sm whitespace-pre-line text-foreground/80">{{ $account['instructions'] }}</p>
        @endif

        <p class="text-sm text-muted-foreground">
            After Send Money, enter the <strong>last 3 digits</strong> of your {{ $wallet['name'] }} number <strong>or</strong> the Transaction ID — one is enough (both is fine).
        </p>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form-field :id="$idPrefix.'-sender'" :label="'Last 3 digits of your '.$wallet['name'].' number'" :error="$errors->first('payment_sender_number') ?: null">
                <x-ui.input
                    id="{{ $idPrefix }}-sender"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    wire:model="{{ $model }}.sender_number"
                    x-on:input.capture="$el.value = $el.value.replace(/\D+/g, '').slice(0, 3)"
                    placeholder="e.g. 678"
                    maxlength="3"
                    class="font-mono tracking-[0.35em]"
                    :invalid="$errors->has('payment_sender_number')"
                />
            </x-form-field>
            <x-form-field :id="$idPrefix.'-trx'" label="Transaction ID (TrxID)" :error="$errors->first('transaction_id') ?: null">
                <x-ui.input
                    id="{{ $idPrefix }}-trx"
                    wire:model="{{ $model }}.transaction_id"
                    x-on:input.capture="$el.value = $el.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 20)"
                    placeholder="e.g. 9AB7CD6E5F"
                    autocomplete="off"
                    spellcheck="false"
                    class="font-mono tracking-wider uppercase"
                    :invalid="$errors->has('transaction_id')"
                />
            </x-form-field>
        </div>

        <p class="flex items-start gap-2 text-xs text-muted-foreground">
            <x-lucide-shield-check class="mt-0.5 size-4 shrink-0 text-primary" />
            We check every payment against our {{ $wallet['name'] }} statement. Your order is confirmed as soon as the payment is verified.
        </p>
    </div>
@endif
