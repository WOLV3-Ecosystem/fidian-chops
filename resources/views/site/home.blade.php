@use('App\Support\SiteContent', 'C')
@php $G = C::gallery(); $wb = $branch ?? $branches->first(); @endphp
<x-layouts.site path="/">
<section class="hero" style="padding:0"><img src="{{ C::img(C::hero(), 1600) }}" alt="A spread of Fidian Chops food: jollof rice, grilled chicken and sides" fetchpriority="high"><div class="wrap"><span class="tag">Restaurant, café and bakery · Jos, Plateau State</span><h1>Hot from the pot, in Jos.</h1><p class="l">Fidian Chops is a modern restaurant in Jos, Plateau State, Nigeria, serving freshly prepared meals including grilled chicken, jollof rice, swallow dishes, suya and refreshing drinks. We offer dine-in, takeaway, and food delivery services across our branches.</p><div class="row"><button class="btn" type="button" x-data x-on:click="$dispatch('cart-open')">Order now <x-icon name="ar" /></button><a class="btn w o" href="{{ route('branches') }}">Find a branch</a></div><small>Three branches · Delivery fee confirmed by the branch</small></div></section>

<livewire:site.menu-board variant="home" />

<section><div class="wrap two"><div style="position:relative" class="rv"><div class="arch"><img src="{{ C::img($G[6]['src'], 900) }}" alt="{{ $G[6]['alt'] }}" loading="lazy"></div><div class="ins"><img src="{{ C::img($G[3]['src'], 500) }}" alt="{{ $G[3]['alt'] }}" loading="lazy"></div></div><div style="padding-top:40px"><h2>About Fidian Chops</h2><div class="soft" style="margin-top:24px;display:grid;gap:20px;font-size:17px">@include('site.partials.about-text')</div><div class="orn"><i></i><span class="scr">blending taste with creativity...</span><i></i></div></div></div></section>

<section class="dk"><div class="wrap why"><div><h2>Why people come back.</h2><p>Six things we hold ourselves to at every Fidian Chops branch in Jos.</p></div><div>
    @foreach (C::why() as $w)<div class="wy rv"><x-why-icon :name="$w['icon']" /><div><h3>{{ $w['title'] }}</h3><p>{{ $w['line'] }}</p></div></div>@endforeach
</div></div></section>

<section><div class="wrap two" style="grid-template-columns:1fr 1fr;align-items:center"><div class="cg rv"><img src="{{ C::img($G[0]['src'], 900) }}" alt="{{ $G[0]['alt'] }}" loading="lazy"><img src="{{ C::img($G[4]['src'], 500) }}" alt="{{ $G[4]['alt'] }}" loading="lazy"><img src="{{ C::img($G[9]['src'], 500) }}" alt="{{ $G[9]['alt'] }}" loading="lazy"></div><div><h2>Cakes for the big day — and the small ones.</h2><p class="soft" style="margin-top:16px;max-width:28rem">From cupcakes to two-layer celebration cakes in 6, 8 and 10 inch sizes. Tell the branch your date, flavour and design, and pick up at any branch in Jos.</p><div class="tw"><table><tr><th>Size</th><th>1 layer</th><th>2 layers</th></tr>@foreach ([['6-inch', 15000, 25000], ['8-inch', 20000, 35000], ['10-inch', 25000, 45000]] as $r)<tr><td>{{ $r[0] }}</td><td>{{ C::naira($r[1]) }}</td><td>{{ C::naira($r[2]) }}</td></tr>@endforeach</table></div><a class="btn" style="margin-top:24px" target="_blank" rel="noopener" href="{{ C::whatsapp($wb->whatsapp, "Hello Fidian Chops, I'd like to order a cake. Please can you help me choose a size?") }}">Order a cake on WhatsApp <x-icon name="ar" /></a></div></div></section>

<section class="ash"><div class="wrap"><div class="head"><h2>From our kitchen in Jos.</h2><p class="soft">Jollof, fried rice, grills and sides, plated the way they leave the counter.</p></div><div class="gal">
    @foreach ($G as $i => $g)<img class="{{ ['s22', '', '', '', 't', '', '', 's2', '', ''][$i] ?? '' }} rv" style="transition-delay:{{ $i * 50 }}ms" src="{{ C::img($g['src'], $i === 0 ? 900 : 600) }}" alt="{{ $g['alt'] }}" loading="lazy">@endforeach
</div></div></section>

<section><div class="wrap srv"><div><h2>Our services</h2><p class="soft" style="margin-top:16px;max-width:18rem">A kitchen, a café and a bakery under one roof — plus space to host.</p><a class="lnk" href="{{ route('services') }}" style="margin-top:20px">See all services <x-icon name="ar" style="width:14px" /></a></div>@include('site.partials.services-list')</div></section>

<section class="dk"><div class="wrap"><h2>Our moments</h2><p style="margin-top:16px;color:rgba(255,255,255,.7)">A look inside the kitchen and around the table at Fidian Chops.</p><div class="vid">
    @foreach (C::videos() as $v)<video src="{{ $v['src'] }}" controls playsinline muted preload="metadata" aria-label="{{ $v['label'] }}"></video>@endforeach
</div></div></section>

<section class="ash"><div class="wrap"><div class="head"><div><h2>Find us</h2><p class="soft" style="margin-top:12px">Three Fidian Chops branches in Jos. Choose the one nearest you to see its menu and order.</p></div></div>
    @foreach ($branches as $i => $b)@include('site.partials.branch-card', ['b' => $b, 'i' => $i])@endforeach
</div></section>

<section><div class="wrap ct"><div><h2>Contact Fidian Chops</h2><p class="soft" style="margin-top:16px;font-size:18px;max-width:26rem">Reach us directly for orders, reservations, or enquiries.</p><div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:32px"><a class="btn" href="{{ $wb->phone_href }}"><x-icon name="ph" />Call now</a><a class="btn o" target="_blank" rel="noopener" href="https://wa.me/{{ $wb->whatsapp }}"><x-icon name="wa" />WhatsApp</a></div><p class="soft" style="font-size:14px;margin-top:12px">Calling {{ $wb->short_name }}. <a href="{{ route('contact') }}" style="text-decoration:underline">Other branches</a> ›</p></div>
<div class="inf" style="margin-top:0"><div><span class="c"><x-icon name="ph" /></span><span><small>Phone</small><b>{{ $wb->phone }}</b></span></div><div><span class="c"><x-icon name="ml" /></span><span><small>Email</small><b>{{ C::site()['email'] }}</b></span></div><div><span class="c"><x-icon name="pin" /></span><span><small>Location</small><b>{{ C::site()['location'] }}</b></span></div></div></div></section>

@include('site.partials.cta')
</x-layouts.site>
