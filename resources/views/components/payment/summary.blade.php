{{-- Payment summary for an order (OrderResource array): method, the submitted TrxID and its review outcome. --}}
@props(['order'])

@php
    use App\Support\Format;
    use App\Support\Wallets;

    $payment = $order['payment'] ?? null;
    $note = 'flex items-start gap-2 rounded-lg px-3 py-2 text-xs';
@endphp

<div {{ $attributes->twMerge('space-y-3') }}>
    <div class="flex items-center gap-3">
        <x-payment.wallet-mark :method="$order['payment_method']" class="size-8 text-[10px]" />
        <p class="font-medium text-foreground">{{ Format::paymentMethod($order['payment_method']) }}</p>
    </div>

    @if ($payment)
        <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-muted-foreground">
            @if ($payment['transaction_id'])
                <dt>TrxID</dt>
                <dd class="font-mono text-foreground">{{ $payment['transaction_id'] }}</dd>
            @endif
            @if ($payment['sender_number'])
                <dt>Last 3 digits</dt>
                <dd class="font-mono tracking-wider text-foreground">{{ $payment['sender_number'] }}</dd>
            @endif
            @if ($payment['account_number'])
                <dt>Sent to</dt>
                <dd class="text-foreground">{{ Wallets::formatNumber($payment['account_number']) }}</dd>
            @endif
        </dl>
    @endif

    @if ($order['payment_status'] === 'verifying')
        <p class="{{ $note }} bg-sky-50 text-sky-800">
            <x-lucide-clock class="mt-px size-3.5 shrink-0" />
            <span>We are checking your payment. Your order will be confirmed once it is verified.</span>
        </p>
    @endif
    @if ($order['payment_status'] === 'paid' && Wallets::isWallet($order['payment_method']))
        <p class="{{ $note }} bg-green-50 text-green-800">
            <x-lucide-circle-check class="mt-px size-3.5 shrink-0" />
            <span>Payment verified{{ ! empty($payment['reviewed_at']) ? ' on '.Format::date($payment['reviewed_at']) : '' }}.</span>
        </p>
    @endif
    @if ($order['payment_status'] === 'failed' && ($payment['status'] ?? null) === 'rejected')
        <p class="{{ $note }} bg-destructive/10 text-destructive">
            <x-lucide-circle-alert class="mt-px size-3.5 shrink-0" />
            <span>We couldn&apos;t verify this payment{{ $payment['rejection_reason'] ? ': '.$payment['rejection_reason'] : '.' }}</span>
        </p>
    @endif
</div>
