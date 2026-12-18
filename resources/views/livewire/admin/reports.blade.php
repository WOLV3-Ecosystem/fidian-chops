<div>
    <h1 class="text-4xl">Reports · {{ $scopeName }}</h1>
    <p class="mt-1 text-sm text-soft">Paid orders only. Cancelled, expired and refunded orders are not counted as sales.</p>

    <div class="mt-5 flex flex-wrap items-end gap-3">
        @if ($branches->isNotEmpty())
            <label class="text-sm font-semibold">Branch
                <select wire:model.live="branchId" class="ml-2 rounded-xl border border-line bg-warm px-3 py-2 text-sm font-normal">
                    <option value="">All branches</option>@foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->short_name }}</option>@endforeach
                </select>
            </label>
        @endif
        <label class="text-sm font-semibold">From <input type="date" wire:model.live="from" class="ml-1 rounded-xl border border-line bg-warm px-3 py-2 text-sm font-normal"></label>
        <label class="text-sm font-semibold">To <input type="date" wire:model.live="to" class="ml-1 rounded-xl border border-line bg-warm px-3 py-2 text-sm font-normal"></label>
        <x-ui.button variant="ghost" wire:click="preset('today')">Today</x-ui.button>
        <x-ui.button variant="ghost" wire:click="preset('7')">Last 7 days</x-ui.button>
        <x-ui.button variant="ghost" wire:click="preset('30')">Last 30 days</x-ui.button>
    </div>
    @unless ($validDates)<p class="mt-3 rounded-xl bg-brand/10 p-3 text-sm text-brand" role="alert">Choose a valid date range (the end date cannot be before the start date). Showing the last 7 days.</p>@endunless

    <div class="mt-6 grid gap-4 md:grid-cols-4">
        <x-ui.card><p class="text-sm text-soft">Sales</p><p class="font-display text-3xl">₦{{ number_format($summary['sales']) }}</p></x-ui.card>
        <x-ui.card><p class="text-sm text-soft">Orders</p><p class="font-display text-3xl">{{ $summary['orders'] }}</p></x-ui.card>
        <x-ui.card><p class="text-sm text-soft">Average order</p><p class="font-display text-3xl">₦{{ number_format($summary['average']) }}</p></x-ui.card>
        <x-ui.card><p class="text-sm text-soft">Delivery / pickup</p><p class="font-display text-3xl">{{ $summary['delivery'] }} / {{ $summary['pickup'] }}</p></x-ui.card>
    </div>
    <p class="mt-3 text-sm text-soft">Refunded: ₦{{ number_format($summary['refunded']) }} · Cancelled orders: {{ $summary['cancelled'] }}</p>

    @if ($perBranch->count() > 1)
        <h2 class="mt-8 text-2xl">By branch</h2>
        <div class="mt-3 overflow-x-auto rounded-[1.25rem] border border-line bg-warm"><table class="w-full text-sm">
            <thead class="bg-ash text-left text-xs text-soft"><tr><th class="p-3">Branch</th><th class="p-3">Orders</th><th class="p-3">Sales</th></tr></thead>
            <tbody>@foreach ($perBranch as $r)<tr class="border-t border-line"><td class="p-3 font-semibold">{{ $r['branch']->short_name }}</td><td class="p-3">{{ $r['orders'] }}</td><td class="p-3">₦{{ number_format($r['sales']) }}</td></tr>@endforeach</tbody>
        </table></div>
    @endif

    <h2 class="mt-8 text-2xl">Top dishes</h2>
    <div class="mt-3 overflow-x-auto rounded-[1.25rem] border border-line bg-warm"><table class="w-full text-sm">
        <thead class="bg-ash text-left text-xs text-soft"><tr><th class="p-3">Dish</th><th class="p-3">Sold</th><th class="p-3">Revenue</th></tr></thead>
        <tbody>
        @forelse ($top as $t)<tr class="border-t border-line"><td class="p-3 font-semibold">{{ $t->name }}</td><td class="p-3">{{ $t->qty }}</td><td class="p-3">₦{{ number_format($t->revenue) }}</td></tr>
        @empty<tr><td colspan="3" class="p-6 text-center text-soft">No paid orders in this period.</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
