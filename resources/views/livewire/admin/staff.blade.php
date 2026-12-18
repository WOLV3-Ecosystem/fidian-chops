<div>
    <h1 class="text-4xl">Staff</h1>
    <p class="mt-1 text-sm text-soft">Cashier and Kitchen accounts receive new orders. Managers and the Super Admin do not.</p>

    @if ($tempPassword)
        <div class="mt-4 rounded-xl border border-gold bg-gold/10 p-4 text-sm" role="alert">
            Temporary password for <b>{{ $tempFor }}</b>: <code class="rounded bg-warm px-2 py-1 font-bold">{{ $tempPassword }}</code><br>
            Shown only once. Give it to the person privately, and ask them to change it after signing in.
        </div>
    @endif
    @if ($message)<p class="mt-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ $message }}</p>@endif
    @if ($error)<p class="mt-4 rounded-xl bg-brand/10 p-3 text-sm text-brand" role="alert">{{ $error }}</p>@endif

    @if (count($roles))
        <x-ui.card class="mt-6">
            <h2 class="text-xl">Add a team member</h2>
            <form wire:submit="create" class="mt-3 grid gap-3 md:grid-cols-5 md:items-end">
                <label class="text-sm font-semibold">Name<input wire:model="name" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm font-normal">@error('name')<span class="text-xs font-normal text-brand">{{ $message }}</span>@enderror</label>
                <label class="text-sm font-semibold">Email<input wire:model="email" type="email" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm font-normal">@error('email')<span class="text-xs font-normal text-brand">{{ $message }}</span>@enderror</label>
                <label class="text-sm font-semibold">Role<select wire:model="role" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm font-normal">@foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select></label>
                @if ($branches->isNotEmpty())
                    <label class="text-sm font-semibold">Branch<select wire:model="branchId" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm font-normal">@foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->short_name }}</option>@endforeach</select></label>
                @endif
                <x-ui.button type="submit">Create account</x-ui.button>
            </form>
        </x-ui.card>
    @endif

    <div class="mt-8 overflow-x-auto rounded-[1.25rem] border border-line bg-warm">
        <table class="w-full min-w-[640px] text-sm">
            <thead class="bg-ash text-left text-xs text-soft"><tr><th class="p-3">Name</th><th class="p-3">Role</th><th class="p-3">Branch</th><th class="p-3">Status</th><th class="p-3"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr class="border-t border-line" wire:key="user-{{ $u->id }}">
                    <td class="p-3"><b>{{ $u->name }}</b><br><span class="text-xs text-soft">{{ $u->email }}</span></td>
                    <td class="p-3">{{ $u->role->label() }}</td>
                    <td class="p-3">{{ $u->branch?->short_name ?? 'All' }}</td>
                    <td class="p-3"><x-ui.badge :tone="$u->is_active ? 'ok' : 'danger'">{{ $u->is_active ? 'Active' : 'Deactivated' }}</x-ui.badge></td>
                    <td class="p-3 text-right">
                        @can('manage', $u)
                            <x-ui.button variant="ghost" class="!px-3 !py-1 !text-xs" wire:click="toggleActive({{ $u->id }})">{{ $u->is_active ? 'Deactivate' : 'Reactivate' }}</x-ui.button>
                            <x-ui.button variant="ghost" class="!px-3 !py-1 !text-xs" wire:click="resetPassword({{ $u->id }})" wire:confirm="Create a new temporary password for {{ $u->name }}?">Reset password</x-ui.button>
                        @endcan
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
