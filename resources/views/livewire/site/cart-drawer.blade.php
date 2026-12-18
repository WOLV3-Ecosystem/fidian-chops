@use('App\Support\SiteContent', 'C')
<div x-data x-on:keydown.escape.window="$wire.close()">
    <div class="sc {{ $open ? 'on' : '' }}" wire:click="close"></div>
    <aside class="dr {{ $open ? 'on' : '' }}" aria-label="Your order" @if (! $open) aria-hidden="true" inert @endif>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px">
            <div><h3>Your order</h3><p class="soft" style="font-size:14px">{{ $branch?->name ?? 'Choose a branch first' }}</p></div>
            <button class="pill" type="button" wire:click="close" aria-label="Close">✕</button>
        </div>

        <div>
            @forelse ($lines as $l)
                <div class="ln2" wire:key="line-{{ $l['key'] }}">
                    <span class="n">{{ $l['name'] }}<br><span class="soft" style="font-weight:400;font-size:13px">{{ $l['ranged'] ? 'from ' : '' }}{{ C::naira($l['unit']) }} each{!! $l['problem'] ? ' · <b style="color:var(--brand)">no longer available</b>' : '' !!}</span></span>
                    <span class="q"><button type="button" wire:click="dec('{{ $l['key'] }}')" aria-label="Remove one {{ $l['name'] }}">−</button>{{ $l['qty'] }}<button type="button" wire:click="inc('{{ $l['key'] }}')" aria-label="Add one {{ $l['name'] }}">+</button></span>
                    <b>{{ C::naira($l['total']) }}</b>
                    <button type="button" class="add" style="border-color:var(--line);color:var(--soft)" wire:click="remove('{{ $l['key'] }}')" aria-label="Remove {{ $l['name'] }}"><x-icon name="tr" style="width:14px" /></button>
                </div>
            @empty
                <p class="soft" style="margin:24px 0">Your order is empty. Add something from the menu.</p>
            @endforelse
        </div>

        <label for="on">Your name</label><input class="f" id="on" wire:model.live.debounce.400ms="name" autocomplete="name">@error('name')<small class="err">{{ $message }}</small>@enderror
        <label for="op">Phone</label><input class="f" id="op" type="tel" wire:model.live.debounce.400ms="phone" autocomplete="tel">@error('phone')<small class="err">Enter a valid phone number.</small>@enderror
        <label for="oe">Email (for your payment receipt)</label><input class="f" id="oe" type="email" wire:model="email" autocomplete="email">@error('email')<small class="err">{{ $message }}</small>@enderror
        <label for="omd">How do you want it?</label>
        <select class="f" id="omd" wire:model.live="mode"><option>Delivery</option><option>Pickup</option></select>
        @if ($mode === 'Delivery')
            <label for="oa">Delivery address</label><textarea class="f" id="oa" rows="2" wire:model.live.debounce.400ms="address" autocomplete="street-address"></textarea>@error('address')<small class="err">{{ $message }}</small>@enderror
        @endif
        <label for="ont">Note for the kitchen (optional)</label><input class="f" id="ont" wire:model.live.debounce.400ms="note">

        <div class="tot"><span>Subtotal</span><span>{{ $ranged ? 'from ' : '' }}{{ C::naira($subtotal) }}</span></div>
        @if ($fee > 0)<div class="tot" style="font-size:16px;margin-top:0"><span>Delivery</span><span>{{ C::naira($fee) }}</span></div>@endif
        <p class="fine" style="margin:0 0 14px">{{ $ranged ? 'Items with a range are added at their lowest price. The branch confirms your exact size and the final price. ' : '' }}{{ $fee > 0 ? '' : 'Delivery fee confirmed by the branch.' }}</p>

        @if ($error)<p class="fine warn" role="alert" style="margin:0 0 10px">{{ $error }}</p>@endif
        <button class="btn" type="button" wire:click="pay" wire:loading.attr="disabled" style="width:100%;{{ $canPay ? '' : 'opacity:.5' }}" @disabled(! $canPay)><span wire:loading.remove wire:target="pay">Pay online</span><span wire:loading wire:target="pay">Starting payment…</span></button>
        <p class="fine" style="margin:8px 0 0;text-align:center">Pay securely by card, bank transfer or USSD.</p>
        @if ($ranged)<p class="fine warn" style="margin:8px 0 0;text-align:center">Some items in your order come in sizes, so the branch confirms the price. Please order this one on WhatsApp.</p>@endif
        @if ($wa)
            <a class="btn o sm" style="width:100%;margin-top:12px" href="{{ $wa }}" target="_blank" rel="noopener">Or send order on WhatsApp</a>
        @else
            <button class="btn o sm" style="width:100%;margin-top:12px;opacity:.5" disabled>Or send order on WhatsApp</button>
        @endif
    </aside>
</div>
