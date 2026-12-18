@props(['paise', 'signed' => false])

{{-- Renders a paise integer as rupees. With :signed, gains are green and
     losses red, which is what the trading and ledger screens want. --}}
@php($tone = ! $signed ? '' : ($paise > 0 ? 'text-emerald-600' : ($paise < 0 ? 'text-rose-600' : '')))

<span {{ $attributes->merge(['class' => 'tabular-nums '.$tone]) }}>
    {{ $signed && $paise > 0 ? '+' : '' }}{{ \App\Support\Money::format($paise) }}
</span>
