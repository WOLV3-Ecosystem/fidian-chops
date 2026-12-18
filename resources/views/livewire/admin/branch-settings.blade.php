<div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-4xl">Branch · {{ $branch->short_name }}</h1>
        @if ($branches->isNotEmpty())
            <label class="text-sm font-semibold">Branch
                <select wire:model.live="branchId" class="ml-2 rounded-xl border border-line bg-warm px-3 py-2 text-sm font-normal">@foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->short_name }}</option>@endforeach</select>
            </label>
        @endif
    </div>
    @if ($message)<p class="mt-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ $message }}</p>@endif

    @if ($canOpenClose)
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <x-ui.card>
                <h2 class="text-xl">Online orders</h2>
                <p class="mt-1 text-sm text-soft">Pause when the kitchen is overwhelmed. Orders already paid are not affected.</p>
                <p class="mt-3"><x-ui.badge :tone="$branch->accepts_orders ? 'ok' : 'danger'">{{ $branch->accepts_orders ? 'Taking orders' : 'PAUSED' }}</x-ui.badge></p>
                <x-ui.button class="mt-3" :variant="$branch->accepts_orders ? 'danger' : 'primary'" wire:click="toggleAcceptingOrders" wire:confirm="Change whether this branch takes online orders?">{{ $branch->accepts_orders ? 'Pause online orders' : 'Resume online orders' }}</x-ui.button>
            </x-ui.card>
            <x-ui.card>
                <h2 class="text-xl">Open or closed</h2>
                <p class="mt-1 text-sm text-soft">What visitors see on the website for this branch.</p>
                <p class="mt-3"><x-ui.badge :tone="$branch->is_open ? 'ok' : 'warn'">{{ $branch->is_open ? 'Open' : 'Closed' }}</x-ui.badge></p>
                <x-ui.button class="mt-3" variant="ghost" wire:click="toggleOpen">{{ $branch->is_open ? 'Mark as closed' : 'Mark as open' }}</x-ui.button>
            </x-ui.card>
        </div>
    @endif

    @if ($canSettings)
        <x-ui.card class="mt-6 max-w-2xl">
            <h2 class="text-xl">Details</h2>
            <form wire:submit="save" class="mt-3 space-y-4">
                <label class="block text-sm font-semibold">Delivery fee (₦, 0 = branch collects it on delivery)<input type="number" min="0" wire:model="deliveryFee" class="mt-1 block w-full rounded-xl border border-line px-3 py-2 text-sm font-normal">@error('deliveryFee')<span class="text-xs font-normal text-brand">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold">Shared inbox for new-order emails (optional)<input type="email" wire:model="alertEmail" class="mt-1 block w-full rounded-xl border border-line px-3 py-2 text-sm font-normal">@error('alertEmail')<span class="text-xs font-normal text-brand">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold">Opening hours (shown on the website)<textarea rows="3" wire:model="hoursText" class="mt-1 block w-full rounded-xl border border-line px-3 py-2 text-sm font-normal" placeholder="Mon to Sat 8am to 9pm, Sun 12pm to 8pm"></textarea>@error('hoursText')<span class="text-xs font-normal text-brand">{{ $message }}</span>@enderror</label>
                <x-ui.button type="submit">Save details</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
