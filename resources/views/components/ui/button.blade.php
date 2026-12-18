@props(['variant' => 'primary', 'type' => 'button'])
@php
    $styles = match ($variant) {
        'primary' => 'bg-brand text-white hover:bg-brand-dark',
        'ghost' => 'border border-line bg-warm text-ink hover:border-ink',
        'danger' => 'border border-brand text-brand hover:bg-brand hover:text-white',
        default => 'bg-ink text-white hover:bg-black',
    };
@endphp
<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold transition disabled:opacity-50 disabled:pointer-events-none $styles"]) }}>{{ $slot }}</button>
