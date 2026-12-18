@use('App\Support\SiteContent', 'C')
<div class="tabs" role="tablist">
    @foreach ($categories as $c)
        <button class="tab" role="tab" type="button" wire:click="choose('{{ $c->slug }}')" aria-selected="{{ $c->slug === $category && $term === '' ? 'true' : 'false' }}" wire:key="tab-{{ $c->id }}">{{ $c->title }}</button>
    @endforeach
</div>
<div class="card">
    @forelse ($groups as $g)
        @if ($term !== '')<h3 style="font-size:24px;margin:16px 0 4px">{{ $g['category']->title }}</h3>@endif
        <div class="mg">
            @foreach ($g['items'] as $item)
                @php
                    $e = $entries[$item->id];
                    $hasSizes = $item->sizes->isNotEmpty();
                    $ranged = $item->range_max_ngn !== null && ! $hasSizes;
                    $sel = $hasSizes ? ($item->sizes->firstWhere('id', (int) ($sizes[$item->id] ?? 0)) ?? $item->sizes->first()) : null;
                    $price = $sel?->price_ngn ?? $e->effectivePrice();
                @endphp
                <div class="it" wire:key="item-{{ $item->id }}">
                    <span class="n">{{ $item->name }}
                        @if ($ranged)<small>final price confirmed by the branch</small>@endif
                        @if ($hasSizes)
                            <select class="sz" wire:model.live="sizes.{{ $item->id }}" aria-label="Size for {{ $item->name }}">
                                @foreach ($item->sizes as $s)<option value="{{ $s->id }}">{{ $s->label }} · {{ C::naira($s->price_ngn) }}</option>@endforeach
                            </select>
                        @endif
                    </span>
                    <span class="d"></span>
                    <span class="p">{{ $ranged ? 'from ' : '' }}{{ C::naira($price) }}</span>
                    @if ($e->is_available)
                        <button class="add" type="button" wire:click="add({{ $item->id }})" aria-label="Add {{ $item->name }} to order"><x-icon name="pl" style="width:16px" /></button>
                    @else
                        <span class="so">Sold out</span>
                    @endif
                </div>
            @endforeach
        </div>
    @empty
        <p class="soft" style="padding:40px;text-align:center">@if (! $branch) Choose your branch to see its menu.@else Nothing matches “{{ $search }}” at this branch. Try another dish, or ask us on WhatsApp.@endif</p>
    @endforelse
</div>
<p class="fine">Items with a range are added at their lowest price. The branch confirms your exact size and the final price. Delivery fee confirmed by the branch.</p>
