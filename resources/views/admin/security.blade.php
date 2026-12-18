<x-layouts.admin title="Security | Fidian Chops Admin">
    <h1 class="text-4xl">Security</h1>
    @if (session('status'))<p class="mt-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ session('status') }}</p>@endif
    @if (session('recovery_codes'))
        <div class="mt-4 rounded-xl border border-gold bg-gold/10 p-4 text-sm" role="alert">
            <b>Save these recovery codes now.</b> Each works once if you lose your phone. They are shown only this one time.
            <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-base md:grid-cols-4">@foreach (session('recovery_codes') as $c)<li>{{ $c }}</li>@endforeach</ul>
        </div>
    @endif

    <x-ui.card class="mt-6 max-w-2xl">
        <h2 class="text-2xl">Two-step sign-in</h2>
        @if ($enabled)
            <p class="mt-2"><x-ui.badge tone="ok">On</x-ui.badge> <span class="text-sm text-soft">{{ $codesLeft }} recovery code(s) left.</span></p>
            <form method="POST" action="{{ route('admin.security.recovery') }}" class="mt-4 flex flex-wrap items-end gap-3">@csrf
                <x-ui.field label="Your password" name="current_password" type="password" required autocomplete="current-password" />
                <x-ui.button variant="ghost" type="submit">Make new recovery codes</x-ui.button>
            </form>
            @unless (auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('admin.security.disable') }}" class="mt-4 flex flex-wrap items-end gap-3">@csrf @method('DELETE')
                    <x-ui.field label="Your password" name="current_password" type="password" required autocomplete="current-password" />
                    <x-ui.button variant="danger" type="submit">Turn off</x-ui.button>
                </form>
            @else
                <p class="mt-4 text-xs text-soft">Super Admin accounts must keep this on.</p>
            @endunless
        @elseif ($setup)
            <p class="mt-2 text-sm">1. In an authenticator app (Google Authenticator, Microsoft Authenticator or Authy) choose <b>Add account</b> then <b>Enter a setup key</b>.<br>
                2. Type this key (account: {{ auth()->user()->email }}, type: time-based):</p>
            <p class="mt-3 select-all rounded-xl bg-ash p-3 font-mono text-lg tracking-widest">{{ implode(' ', str_split($setup['secret'], 4)) }}</p>
            <form method="POST" action="{{ route('admin.security.confirm') }}" class="mt-4 flex flex-wrap items-end gap-3">@csrf
                <x-ui.field label="3. Enter the 6-digit code it shows" name="code" inputmode="numeric" autocomplete="one-time-code" required />
                <x-ui.button type="submit">Turn on</x-ui.button>
            </form>
        @else
            <p class="mt-2 text-sm text-soft">Adds a 6-digit code from your phone to every sign-in, so a stolen password alone is not enough.{{ auth()->user()->isSuperAdmin() ? ' Required for Super Admin accounts.' : '' }}</p>
            <form method="POST" action="{{ route('admin.security.start') }}" class="mt-4">@csrf<x-ui.button type="submit">Set up two-step sign-in</x-ui.button></form>
        @endif
    </x-ui.card>
</x-layouts.admin>
