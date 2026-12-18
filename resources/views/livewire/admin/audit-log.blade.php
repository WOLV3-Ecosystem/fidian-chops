<div>
    <h1 class="text-4xl">Audit log</h1>
    <p class="mt-1 text-sm text-soft">Every important change, with who made it and when. Entries cannot be edited or deleted.</p>
    <input wire:model.live.debounce.300ms="search" placeholder="Filter, e.g. price, refund, staff" class="mt-4 w-full max-w-sm rounded-xl border border-line px-3 py-2 text-sm" aria-label="Filter the log">
    <div class="mt-4 overflow-x-auto rounded-[1.25rem] border border-line bg-warm">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="bg-ash text-left text-xs text-soft"><tr><th class="p-3">When</th><th class="p-3">Who</th><th class="p-3">Branch</th><th class="p-3">What</th><th class="p-3">Details</th></tr></thead>
            <tbody>
            @forelse ($entries as $e)
                <tr class="border-t border-line align-top">
                    <td class="p-3 whitespace-nowrap">{{ $e->created_at->format('d M Y H:i') }}</td>
                    <td class="p-3">{{ $e->user?->name ?? 'System / customer' }}</td>
                    <td class="p-3">{{ $e->branch?->short_name ?? '—' }}</td>
                    <td class="p-3 font-semibold">{{ $e->action }}</td>
                    <td class="p-3 text-xs text-soft">{{ $e->before ? 'Before: '.json_encode($e->before) : '' }} {{ $e->after ? 'After: '.json_encode($e->after) : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-center text-soft">Nothing recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
</div>
