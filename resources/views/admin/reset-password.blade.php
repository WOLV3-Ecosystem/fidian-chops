<x-layouts.admin title="Choose a new password | Fidian Chops Admin">
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="text-4xl">Choose a new password</h1>
        <x-ui.card class="mt-6">
            <form method="POST" action="{{ route('admin.password.store') }}" class="space-y-4">@csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-ui.field label="Email" name="email" type="email" :value="old('email', $email)" required />
                <x-ui.field label="New password (12+ characters, upper and lower case, a number)" name="password" type="password" required autocomplete="new-password" />
                <x-ui.field label="Repeat new password" name="password_confirmation" type="password" required autocomplete="new-password" />
                <x-ui.button type="submit" class="w-full">Save new password</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.admin>
