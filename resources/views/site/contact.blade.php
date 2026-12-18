@use('App\Support\SiteContent', 'C')
@php
    $start = max(0, $branches->search(fn ($b) => $b->id === $branch?->id) ?: 0);
    $data = $branches->map(fn ($b) => ['short' => $b->short_name, 'phone' => $b->phone, 'tel' => $b->phone_href, 'wa' => $b->whatsapp])->values();
@endphp
<x-layouts.site path="/contact" title="Contact Fidian Chops | Jos" description="Call or WhatsApp any Fidian Chops branch in Jos for orders, reservations or enquiries.">
@include('site.partials.page-head', ['title' => 'Contact Fidian Chops', 'lead' => 'Reach us directly for orders, reservations, or enquiries.'])
<section><div class="wrap ct" x-data="{ branches: @js($data), i: {{ $start }}, name: '', phone: '', msg: '', get b() { return this.branches[this.i] } }">
    <div>
        <p style="font-weight:600;font-size:15px">Which branch are you contacting?</p>
        <div class="chips"><template x-for="(x, k) in branches" :key="k"><button type="button" class="tab" x-text="x.short" x-on:click="i = k" x-bind:style="i === k ? 'background:var(--brand);color:#fff;border-color:var(--brand)' : ''"></button></template></div>
        <div class="inf">
            <div><span class="c"><x-icon name="ph" /></span><span><small>Phone</small><b x-text="b.phone">{{ $data[$start]['phone'] }}</b></span></div>
            <div><span class="c"><x-icon name="wa" /></span><span><small>WhatsApp</small><b>Message this branch</b></span></div>
            <div><span class="c"><x-icon name="pin" /></span><span><small>Location</small><b>{{ C::site()['location'] }}</b></span></div>
            <div><span class="c"><x-icon name="ml" /></span><span><small>Email</small><b>{{ C::site()['email'] }}</b></span></div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:28px"><a class="btn" x-bind:href="b.tel" href="{{ $data[$start]['tel'] }}"><x-icon name="ph" />Call now</a><a class="btn o" target="_blank" rel="noopener" x-bind:href="'https://wa.me/' + b.wa" href="https://wa.me/{{ $data[$start]['wa'] }}"><x-icon name="wa" />WhatsApp</a></div>
    </div>
    <form class="fm" x-on:submit.prevent="window.open('https://wa.me/' + b.wa + '?text=' + encodeURIComponent('Hello Fidian Chops,\nName: ' + name + '\nPhone: ' + phone + '\n' + msg), '_blank')">
        <h2 style="font-size:clamp(30px,3vw,36px)">Send a quick message</h2>
        <p class="soft" style="font-size:14px;margin-top:8px">It opens WhatsApp to <span x-text="b.short">{{ $data[$start]['short'] }}</span> with your message filled in.</p>
        <label for="c1">Your name</label><input class="f" id="c1" x-model="name" required autocomplete="name">
        <label for="c2">Phone</label><input class="f" id="c2" type="tel" x-model="phone" required autocomplete="tel">
        <label for="c3">Message</label><textarea class="f" id="c3" rows="4" x-model="msg" required></textarea>
        <button class="btn" style="width:100%;margin-top:22px">Send on WhatsApp</button>
    </form>
</div></section>
</x-layouts.site>
