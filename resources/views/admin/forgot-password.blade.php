<x-layouts.admin title="Forgot password | Fidian Chops Admin">
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="text-4xl">Forgot your password?</h1>
        <p class="mt-2 text-sm text-soft">Type your work email and we will send a link to choose a new one.</p>
        <x-ui.card class="mt-6">
            @if (session('status'))<p class="mb-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ session('status') }}</p>@endif
            <form method="POST" action="{{ route('admin.password.email') }}" class="space-y-4">@csrf
                <x-ui.field label="Email" name="email" type="email" :value="old('email')" required autofocus />
                <x-ui.button type="submit" class="w-full">Send reset link</x-ui.button>
            </form>
            <a class="mt-4 inline-block text-sm underline" href="{{ route('admin.login') }}">Back to sign in</a>
        </x-ui.card>
    </div>
</x-layouts.admin>
