@props(['tone' => 'neutral'])
@php
    $c = match ($tone) { 'ok' => 'bg-ok/10 text-ok', 'warn' => 'bg-gold/15 text-warn', 'danger' => 'bg-brand/10 text-brand', default => 'bg-ash text-soft' };
@endphp
<span {{ $attributes->merge(['class' => "inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold $c"]) }}>{{ $slot }}</span>
