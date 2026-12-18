<article class="bc {{ $i % 2 ? 'r' : '' }} {{ $branch?->id === $b->id ? 'on' : '' }}">
    <div class="in">
        <{{ $h ?? 'h3' }}>{{ $b->name }}@if ($branch?->id === $b->id)<span class="yb">Your branch</span>@endif</{{ $h ?? 'h3' }}>
        <p class="soft">{{ $b->address }}</p>
        <p class="soft" style="font-size:14px">{{ $b->hours_text ?: 'Opening hours coming soon' }}</p>
        <p class="soft" style="font-size:14px;margin-top:6px">{{ $b->delivery_fee_ngn > 0 ? 'Delivery fee: ₦'.number_format($b->delivery_fee_ngn).'.' : 'Delivery fee confirmed by the branch.' }}</p>
        @unless ($b->accepts_orders)<p style="margin-top:8px"><span class="yb">Not taking online orders right now</span></p>@endunless
        <div class="acts">
            <a class="btn o sm" href="{{ $b->phone_href }}"><x-icon name="ph" />{{ $b->phone }}</a>
            <a class="btn o sm" target="_blank" rel="noopener" href="https://wa.me/{{ $b->whatsapp }}"><x-icon name="wa" />WhatsApp</a>
            <a class="btn o sm" target="_blank" rel="noopener" href="{{ $b->directions_url }}">Get directions <x-icon name="ar" style="width:14px" /></a>
        </div>
        <div class="acts">
            @if ($branch?->id === $b->id)
                <span class="btn sm o" style="border-color:var(--brand);color:var(--brand)">Ordering from here</span>
            @else
                <form method="POST" action="{{ route('branch.choose', $b->slug) }}">@csrf<button class="btn sm" type="submit">Order from this branch</button></form>
            @endif
            <a href="{{ route('menu') }}" style="font-weight:600;font-size:14px">See the menu</a>
        </div>
    </div>
    <iframe src="{{ $b->maps_embed }}" loading="lazy" title="Map of Fidian Chops {{ $b->name }}" referrerpolicy="no-referrer-when-downgrade"></iframe>
</article>
