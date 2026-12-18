@use('App\Support\SiteContent', 'C')
<div>
    @if ($state !== 'none')
        <div class="md on" role="dialog" aria-modal="true" aria-label="Payment confirmation"><div class="mb">
            @if ($state === 'success')
                <h3>Thank you, {{ $receipt['first'] }}. Payment received.</h3>
                <p class="soft" style="margin-top:8px;font-size:14px">Reference <b>{{ $receipt['reference'] }}</b> · {{ $receipt['branch'] }}</p>
                <div style="margin:16px 0">
                    @foreach ($receipt['lines'] as $l)<div class="ln2"><span class="n">{{ $l['label'] }}</span><b>{{ C::naira($l['total']) }}</b></div>@endforeach
                    @if ($receipt['delivery'])<div class="ln2"><span class="n">Delivery</span><b>{{ C::naira($receipt['delivery']) }}</b></div>@endif
                </div>
                <div class="tot"><span>Total paid</span><span>{{ C::naira($receipt['total']) }}</span></div>
                <p class="fine">{{ $receipt['isDelivery'] ? 'Your order is on its way to the kitchen for delivery. The branch confirms the delivery time by phone.' : 'Your order is being prepared for pickup.' }} To make sure the branch sees it quickly, send it on WhatsApp too.</p>
                <a class="btn" style="width:100%;margin-top:14px" target="_blank" rel="noopener" href="{{ $receipt['wa'] }}">Send to {{ $receipt['branchShort'] }} on WhatsApp</a>
                <button class="btn o" style="width:100%;margin-top:10px" type="button" wire:click="close">Back to the site</button>
            @elseif ($state === 'pending')
                <h3>We are still confirming your payment</h3>
                <p class="soft" style="margin-top:8px">This can take a minute. Please refresh this page in a moment. If money left your account, contact the branch with reference <b>{{ $reference }}</b> and we will sort it out straight away.</p>
                <button class="btn" style="width:100%;margin-top:18px" type="button" wire:click="close">Back to the site</button>
            @else
                <h3>We could not confirm your payment yet</h3>
                <p class="soft" style="margin-top:8px">If money left your account, please contact the branch with reference <b>{{ $reference }}</b> and we will sort it out straight away. If you cancelled, nothing was charged.</p>
                <button class="btn" style="width:100%;margin-top:18px" type="button" wire:click="close">Back to the site</button>
            @endif
        </div></div>
    @endif
</div>
