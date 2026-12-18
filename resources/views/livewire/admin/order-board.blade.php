<div wire:poll.5s="refresh" x-data="{ sound: localStorage.getItem('fc_sound') === '1' }" x-on:fc-sound-on.window="sound = true">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl">Orders · {{ $branch->short_name }}</h1>
            <p class="mt-1 text-sm text-soft">Only paid orders appear here. This page refreshes by itself.</p>
        </div>
        <div class="flex items-center gap-3">
            @if ($branches->isNotEmpty())
                <label class="text-sm font-semibold">Branch
                    <select wire:model.live="branchId" class="ml-2 rounded-xl border border-line bg-warm px-3 py-2 text-sm font-normal">
                        @foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->short_name }}</option>@endforeach
                    </select>
                </label>
            @endif
            <x-ui.button x-show="!sound" variant="ghost" x-on:click="fcEnableSound()">Turn on sound alerts</x-ui.button>
            <span x-show="sound" x-cloak class="text-xs font-semibold text-ok">Sound alerts on</span>
        </div>
    </div>

    @if ($error)<p class="mt-4 rounded-xl bg-brand/10 p-3 text-sm text-brand" role="alert">{{ $error }}</p>@endif

    <div class="mt-6 grid gap-4 md:grid-cols-5">
        @foreach ($columns as $status)
            <section aria-label="{{ $status->label() }}">
                <h2 class="mb-2 flex items-center justify-between font-sans text-sm font-bold">{{ $status->label() }}
                    <x-ui.badge :tone="$status->value === 'paid' ? 'danger' : 'neutral'">{{ ($orders[$status->value] ?? collect())->count() }}</x-ui.badge></h2>
                <div class="space-y-3">
                    @forelse ($orders[$status->value] ?? [] as $order)
                        <x-ui.card wire:key="order-{{ $order->id }}" class="!p-4 {{ $status->value === 'paid' ? 'ring-2 ring-brand' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <b class="text-sm">{{ $order->reference }}</b>
                                <x-ui.badge :tone="$order->fulfilment->value === 'delivery' ? 'warn' : 'neutral'">{{ ucfirst($order->fulfilment->value) }}</x-ui.badge>
                            </div>
                            <p class="mt-1 text-xs text-soft">{{ $order->customer_name }} · {{ $order->customer_phone }}</p>
                            @if ($order->address)<p class="text-xs text-soft">{{ $order->address }}</p>@endif
                            <ul class="mt-2 space-y-0.5 text-sm">
                                @foreach ($order->items as $i)<li>{{ $i->qty }} × {{ $i->name }}{{ $i->size_label ? ' ('.$i->size_label.')' : '' }}</li>@endforeach
                            </ul>
                            @if ($order->note)<p class="mt-2 rounded-lg bg-gold/10 p-2 text-xs"><b>Note:</b> {{ $order->note }}</p>@endif
                            <p class="mt-2 text-xs text-soft">₦{{ number_format($order->total_ngn) }} · paid {{ $order->paid_at?->diffForHumans() }}</p>
                            @if ($order->rider_name)<p class="text-xs">Rider: {{ $order->rider_name }}</p>@endif

                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($actions[$order->id] ?? [] as $to)
                                    @if ($to->value === 'out_for_delivery')
                                        <input wire:model="riders.{{ $order->id }}" placeholder="Rider name (optional)" class="w-full rounded-lg border border-line px-2 py-1 text-xs" aria-label="Rider name">
                                    @endif
                                    @if ($to->value === 'cancelled')
                                        <x-ui.button variant="danger" class="!px-3 !py-1.5 !text-xs" wire:click="move({{ $order->id }}, 'cancelled')" wire:confirm="Cancel this paid order? It will then need a refund.">Cancel</x-ui.button>
                                    @else
                                        <x-ui.button class="!px-3 !py-1.5 !text-xs" wire:click="move({{ $order->id }}, '{{ $to->value }}')">{{ match ($to->value) { 'accepted' => 'Accept', 'preparing' => 'Start preparing', 'ready' => 'Mark ready', 'out_for_delivery' => 'Out for delivery', 'completed' => $order->fulfilment->value === 'pickup' ? 'Handed over' : 'Delivered', default => $to->label() } }}</x-ui.button>
                                    @endif
                                @endforeach
                            </div>
                        </x-ui.card>
                    @empty
                        <p class="rounded-xl border border-dashed border-line p-3 text-center text-xs text-soft">None</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    @if ($awaitingRefund->isNotEmpty())
        <section class="mt-10" aria-label="Cancelled orders awaiting refund">
            <h2 class="text-2xl">Cancelled and paid: customer needs a refund</h2>
            <div class="mt-3 space-y-2">
                @foreach ($awaitingRefund as $o)
                    <x-ui.card class="flex flex-wrap items-center justify-between gap-3 !p-4" wire:key="refund-{{ $o->id }}">
                        <span class="text-sm"><b>{{ $o->reference }}</b> · {{ $o->customer_name }} · ₦{{ number_format($o->total_ngn) }}</span>
                        @if ($canRefund)
                            <x-ui.button variant="danger" wire:click="refund({{ $o->id }})" wire:confirm="Refund ₦{{ number_format($o->total_ngn) }} to the customer?">Refund in full</x-ui.button>
                        @else
                            <x-ui.badge tone="warn">Waiting for the Super Admin</x-ui.badge>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>
        </section>
    @endif
</div>
