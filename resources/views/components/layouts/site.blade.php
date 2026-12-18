@props(['title' => 'Fidian Chops | Fresh Food, Grills & Café Experience in Jos', 'description' => 'Fidian Chops is a restaurant, café and bakery in Jos, Plateau State: jollof rice, swallow, egusi soup, suya grills, shawarma, cakes and catering, with dine-in, takeaway and food delivery across three branches.', 'path' => '/'])
@php
    $canonical = rtrim(config('fidian.public_site_url'), '/').($path === '/' ? '' : $path);
    $ld = ['@context' => 'https://schema.org', '@type' => 'Restaurant', 'name' => 'Fidian Chops', 'url' => rtrim(config('fidian.public_site_url'), '/'), 'email' => 'support@fidianchops.com',
        'servesCuisine' => ['Nigerian', 'Grills', 'Cafe', 'Bakery'], 'image' => rtrim(config('fidian.public_site_url'), '/').'/og-image.jpg',
        'department' => $allBranches->map(fn ($b) => ['@type' => 'Restaurant', 'name' => 'Fidian Chops '.$b->short_name, 'telephone' => $b->phone, 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $b->address, 'addressLocality' => 'Jos', 'addressRegion' => 'Plateau State', 'addressCountry' => 'NG']])->values()->all()];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
<meta name="theme-color" content="#e32227">
<meta property="og:type" content="website"><meta property="og:site_name" content="Fidian Chops">
<meta property="og:title" content="{{ $title }}"><meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}"><meta property="og:image" content="{{ rtrim(config('fidian.public_site_url'), '/') }}/og-image.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png"><link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500&family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@vite(['resources/css/site.css', 'resources/js/site.js'])
@livewireStyles
</head>
<body>
<header><div class="wrap bar">
    <div class="hl">
        <a href="{{ route('home') }}" aria-label="Fidian Chops home"><img src="/logo.jpg" alt="Fidian Chops" width="48" height="48"></a>
        <button class="pill" type="button" aria-haspopup="dialog" x-data x-on:click="$dispatch('open-branch-picker')">
            <x-icon name="pin" style="color:var(--brand)" /><span>{{ $currentBranch?->short_name ?? 'Choose branch' }}</span><svg class="ic" viewBox="0 0 24 24" style="width:14px"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    </div>
    <nav aria-label="Main">
        @foreach (['menu' => 'Menu', 'branches' => 'Branches', 'services' => 'Services', 'about' => 'About', 'contact' => 'Contact'] as $r => $label)
            <a href="{{ route($r) }}" @class(['on' => request()->routeIs($r)])>{{ $label }}</a>
        @endforeach
    </nav>
    <button class="cartb" type="button" x-data="{ n: {{ $cartCount }} }" x-on:click="$dispatch('cart-open')" x-on:cart-count.window="n = $event.detail.n">
        <x-icon name="bag" />Your order <b x-text="n" x-effect="n; $el.classList.remove('bump'); void $el.offsetWidth; $el.classList.add('bump')">{{ $cartCount }}</b>
    </button>
</div></header>

<main id="app" class="pg">{{ $slot }}</main>

<footer><div class="wrap">
    <div class="fg">
        <div>
            <img class="fl" src="/logo.jpg" alt="Fidian Chops" width="64" height="64">
            <p style="max-width:22rem">A restaurant, café and bakery in Jos. Jollof, swallow, grills, cakes and catering — blending taste with creativity.</p>
            @php $soc = \App\Support\SiteContent::site()['social']; @endphp
            <div class="soc" aria-label="Social links">
                <a href="{{ $soc['instagram'] }}" aria-label="Instagram" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/></svg></a>
                <a href="{{ $soc['tiktok'] }}" aria-label="TikTok" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><path d="M14 4v10a3.5 3.5 0 1 1-3.5-3.5M14 4c.5 2.5 2 4 4.5 4"/></svg></a>
                <a href="{{ $soc['x'] }}" aria-label="X" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><path d="M5 5l14 14M19 5 5 19"/></svg></a>
                <a href="{{ $soc['facebook'] }}" aria-label="Facebook" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/></svg></a>
            </div>
        </div>
        <div><h2 class="fh">Explore</h2>
            @foreach (['menu' => 'Menu', 'branches' => 'Branches', 'services' => 'Services', 'about' => 'About', 'contact' => 'Contact'] as $r => $label)<a class="ln" href="{{ route($r) }}">{{ $label }}</a>@endforeach
            <a class="ln" href="#" x-data x-on:click.prevent="$dispatch('cart-open')">Your order</a>
        </div>
        <div><h2 class="fh">Branches</h2>@foreach ($allBranches as $b)<div style="margin-bottom:14px"><b>{{ $b->short_name }}</b>{{ $b->phone }}</div>@endforeach</div>
        <div><h2 class="fh">Order &amp; say hello</h2>
            <p>{{ \App\Support\SiteContent::site()['location'] }}</p>
            <a class="ln" href="mailto:{{ \App\Support\SiteContent::site()['email'] }}" style="margin-top:6px">{{ \App\Support\SiteContent::site()['email'] }}</a>
            @php $wb = $currentBranch ?? $allBranches->first(); @endphp
            @if ($wb)<a class="ln" target="_blank" rel="noopener" href="https://wa.me/{{ $wb->whatsapp }}" style="opacity:.8">WhatsApp {{ $wb->short_name }}</a>@endif
            <button class="btn sm" type="button" x-data x-on:click="$dispatch('cart-open')" style="margin-top:10px">Order now</button>
        </div>
    </div>
    <div class="fb"><span>© {{ date('Y') }} Fidian Chops. All rights reserved.</span><span class="scr">blending taste with creativity...</span></div>
</div></footer>

<livewire:site.branch-picker />
<livewire:site.cart-drawer />
<livewire:site.payment-return />
<div class="ts" id="ts" role="status"></div>
@livewireScripts
</body>
</html>
