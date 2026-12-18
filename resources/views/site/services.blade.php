@use('App\Support\SiteContent', 'C')
@php $wb = $branch ?? $branches->first(); @endphp
<x-layouts.site path="/services" title="Food, café, cakes and catering in Jos | Fidian Chops" description="Rice plates, soups, grills, café drinks, celebration cakes, pastries, catering services and a conference hall at Fidian Chops in Jos.">
@include('site.partials.page-head', ['title' => 'What we make, bake and host.', 'lead' => 'Everything at Fidian Chops, from a hot plate of jollof to a two-layer cake and a room for your guests.'])
<section style="padding:64px 0"><div class="wrap">@include('site.partials.services-list', ['h' => 'h2'])</div></section>
<section class="ash"><div class="wrap srv"><div><h2>Catering or conference?</h2><p class="soft" style="margin-top:16px;max-width:24rem">Tell us the date and how many guests. We will reply on WhatsApp with next steps.</p></div>
<form x-data="{ name: '', phone: '', date: '', guests: '', msg: '', sv: 'Catering Services' }"
      x-on:submit.prevent="window.open('https://wa.me/{{ $wb->whatsapp }}?text=' + encodeURIComponent('Hello Fidian Chops, I would like to enquire about ' + sv + '.\nName: ' + name + '\nPhone: ' + phone + '\nDate: ' + date + '\nNumber of guests: ' + guests + '\nMessage: ' + msg), '_blank')">
    <div class="g2"><div><label for="s1">Your name</label><input class="f" id="s1" x-model="name" required autocomplete="name"></div><div><label for="s2">Phone</label><input class="f" id="s2" type="tel" x-model="phone" required autocomplete="tel"></div><div><label for="s3">Date</label><input class="f" id="s3" type="date" x-model="date"></div><div><label for="s4">Number of guests</label><input class="f" id="s4" inputmode="numeric" x-model="guests"></div></div>
    <label>This is about</label><div class="chips">@foreach (['Catering Services', 'Conference Hall'] as $x)<button type="button" class="tab" x-on:click="sv = '{{ $x }}'" x-bind:style="sv === '{{ $x }}' ? 'background:var(--brand);color:#fff;border-color:var(--brand)' : ''">{{ $x }}</button>@endforeach</div>
    <label for="s5">Message</label><textarea class="f" id="s5" rows="3" x-model="msg" placeholder="What are you planning?"></textarea>
    <button class="btn" style="width:100%;margin-top:18px">Send enquiry on WhatsApp</button>
    <p class="fine">This opens WhatsApp with your details filled in. Prefer email? Write to <a href="mailto:{{ C::site()['email'] }}" style="text-decoration:underline">{{ C::site()['email'] }}</a>.</p>
</form></div></section>
</x-layouts.site>
