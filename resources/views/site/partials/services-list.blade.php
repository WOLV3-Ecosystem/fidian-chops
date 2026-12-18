@use('App\Support\SiteContent', 'C')
@php $G = C::gallery(); $SI = [4, 2, 3, 6, 1, 9]; $wb = $branch ?? $branches->first(); $h = $h ?? 'h3'; @endphp
<div class="rows">
    @foreach (C::services() as $i => $s)
        <article class="row3 rv" style="transition-delay:{{ $i * 60 }}ms">
            <div class="th"><img src="{{ C::img($G[$SI[$i]]['src'], 360) }}" alt="{{ $s['name'] }} at Fidian Chops" loading="lazy"></div>
            <div><{{ $h }}><span class="num">0{{ $i + 1 }}</span>{{ $s['name'] }}</{{ $h }}><p class="soft">{{ $s['line'] }}</p>
                <a class="lnk" target="_blank" rel="noopener" href="{{ C::whatsapp($wb->whatsapp, "Hello Fidian Chops, I'd like to enquire about {$s['name']}.") }}">Enquire on WhatsApp</a></div>
            <span class="go" aria-hidden="true"><x-icon name="ar" /></span>
        </article>
    @endforeach
</div>
