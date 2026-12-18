<div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl">Menu · {{ $branch->short_name }}</h1>
            <p class="mt-1 text-sm text-soft">
                Anyone on the team can mark a dish sold out.
                @if ($canPrice) {{ $isGlobal ? 'You can change prices and sizes.' : "You can change this branch's prices (a single change above {$limit}% needs the Super Admin)." }}@endif
            </p>
        </div>
        @if ($branches->isNotEmpty())
            <label class="text-sm font-semibold">Branch
                <select wire:model.live="branchId" class="ml-2 rounded-xl border border-line bg-warm px-3 py-2 text-sm font-normal">
                    @foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->short_name }}</option>@endforeach
                </select>
            </label>
        @endif
    </div>

    @if ($message)<p class="mt-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ $message }}</p>@endif
    @if ($error)<p class="mt-4 rounded-xl bg-brand/10 p-3 text-sm text-brand" role="alert">{{ $error }}</p>@endif

    @if ($isGlobal)
        <x-ui.card class="mt-6">
            <h2 class="text-xl">Add a new dish</h2>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <select wire:model="newCategory" class="rounded-xl border border-line px-3 py-2 text-sm" aria-label="Category"><option value="">Category</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach</select>
                <input wire:model="newName" placeholder="Dish name" class="rounded-xl border border-line px-3 py-2 text-sm" aria-label="Dish name">
                <input wire:model="newPrice" type="number" min="1" placeholder="Price ₦" class="w-28 rounded-xl border border-line px-3 py-2 text-sm" aria-label="Price">
                <x-ui.button wire:click="createItem">Add dish</x-ui.button>
            </div>
        </x-ui.card>
    @endif

    @foreach ($categories as $category)
        <section class="mt-8" aria-label="{{ $category->title }}">
            <h2 class="mb-2 text-2xl">{{ $category->title }}</h2>
            <div class="overflow-x-auto rounded-[1.25rem] border border-line bg-warm">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-ash text-left text-xs text-soft"><tr><th class="p-3">Dish</th><th class="p-3">Price at this branch</th><th class="p-3">Sold out?</th>@if ($canPrice)<th class="p-3">On this menu?</th>@endif @if ($isGlobal)<th class="p-3">Sizes</th>@endif</tr></thead>
                    <tbody>
                    @foreach ($category->items as $item)
                        @php $e = $entries[$item->id] ?? null; @endphp
                        @continue(! $e || (! $e->is_listed && ! $canPrice))
                        <tr class="border-t border-line {{ $e->is_listed ? '' : 'bg-ash/70' }}" wire:key="item-{{ $item->id }}">
                            <td class="p-3 font-semibold">{{ $item->name }}@unless ($e->is_listed)<br><x-ui.badge>Not on this branch's menu</x-ui.badge>@endunless@if ($item->range_max_ngn && $item->sizes->isEmpty())<br><x-ui.badge tone="warn">Sold in sizes: no sizes set, so not payable online</x-ui.badge>@endif</td>
                            <td class="p-3">
                                @if ($canPrice && $e->is_listed && $item->sizes->isEmpty() && ! $item->range_max_ngn)
                                    <div class="flex items-center gap-2"><input type="number" min="1" wire:model="prices.{{ $item->id }}" placeholder="{{ $e->effectivePrice() }}" class="w-24 rounded-lg border border-line px-2 py-1" aria-label="New price for {{ $item->name }}">
                                    <x-ui.button class="!px-3 !py-1 !text-xs" wire:click="savePrice({{ $item->id }})">Save</x-ui.button></div>
                                    <span class="text-xs text-soft">Now ₦{{ number_format($e->effectivePrice()) }}</span>
                                @else
                                    ₦{{ number_format($e->effectivePrice()) }}{{ $item->range_max_ngn ? ' – ₦'.number_format($item->range_max_ngn) : '' }}
                                @endif
                            </td>
                            <td class="p-3"><x-ui.button :variant="$e->is_available ? 'ghost' : 'danger'" class="!px-3 !py-1 !text-xs" wire:click="toggleAvailable({{ $item->id }})">{{ $e->is_available ? 'Available · mark sold out' : 'SOLD OUT · make available' }}</x-ui.button></td>
                            @if ($canPrice)<td class="p-3"><x-ui.button variant="ghost" class="!px-3 !py-1 !text-xs" wire:click="toggleListed({{ $item->id }})">{{ $e->is_listed ? 'Yes · remove' : 'No · add' }}</x-ui.button></td>@endif
                            @if ($isGlobal)
                                <td class="p-3">
                                    @foreach ($item->sizes as $s)<div class="mb-1 text-xs">{{ $s->label }} ₦{{ number_format($s->price_ngn) }} <button class="text-brand underline" wire:click="removeSize({{ $s->id }})">remove</button></div>@endforeach
                                    <div class="flex gap-1"><input wire:model="newSize.{{ $item->id }}.label" placeholder="Size" class="w-20 rounded-lg border border-line px-2 py-1 text-xs" aria-label="Size name"><input wire:model="newSize.{{ $item->id }}.price" type="number" placeholder="₦" class="w-20 rounded-lg border border-line px-2 py-1 text-xs" aria-label="Size price"><x-ui.button variant="ghost" class="!px-2 !py-1 !text-xs" wire:click="addSize({{ $item->id }})">Add</x-ui.button></div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
