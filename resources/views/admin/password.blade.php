<x-layouts.admin title="Change password | Fidian Chops Admin">
    <h1 class="text-4xl">Change your password</h1>
    <x-ui.card class="mt-6 max-w-md">
        @if (session('status'))<p class="mb-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-ui.field label="Current password" name="current_password" type="password" required autocomplete="current-password" />
            <x-ui.field label="New password (12+ characters, upper and lower case, a number)" name="password" type="password" required autocomplete="new-password" />
            <x-ui.field label="Repeat new password" name="password_confirmation" type="password" required autocomplete="new-password" />
            <x-ui.button type="submit">Save password</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.admin>
