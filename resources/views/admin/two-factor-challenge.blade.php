<x-layouts.admin title="Two-step sign-in | Fidian Chops Admin">
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="text-4xl">Enter your code</h1>
        <p class="mt-2 text-sm text-soft">Open your authenticator app and type the 6-digit code for Fidian Chops. Lost your phone? Use one of your recovery codes instead.</p>
        <x-ui.card class="mt-6">
            <form method="POST" action="{{ route('admin.two-factor.verify') }}" class="space-y-4">
                @csrf
                <x-ui.field label="6-digit code or recovery code" name="code" inputmode="text" autocomplete="one-time-code" required autofocus />
                <x-ui.button type="submit" class="w-full">Continue</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.admin>
