@props(['name'])
@php
    $paths = [
        'pin' => '<path d="M12 21s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'ph' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'wa' => '<path d="M4 20l1.3-4A8 8 0 1 1 8.2 19z"/>',
        'ml' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'ar' => '<path d="M7 17 17 7M8 7h9v9"/>',
        'pl' => '<path d="M12 5v14M5 12h14"/>',
        'sr' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'tr' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'bag' => '<path d="M6 8h12l1 12H5zM9 8a3 3 0 0 1 6 0"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'ic']) }} viewBox="0 0 24 24" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
