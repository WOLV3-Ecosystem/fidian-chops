<x-layouts.admin title="Sign in | Fidian Chops Admin">
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="text-4xl">Staff sign in</h1>
        <p class="mt-2 text-sm text-soft">Fidian Chops team accounts only. Ask your manager if you need access.</p>
        <x-ui.card class="mt-6">
            <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
                @csrf
                <x-ui.field label="Email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
                <x-ui.field label="Password" name="password" type="password" required autocomplete="current-password" />
                <x-ui.button type="submit" class="w-full">Sign in</x-ui.button>
            </form>
            @if (session('status'))<p class="mt-4 rounded-xl bg-ok/10 p-3 text-sm text-ok" role="status">{{ session('status') }}</p>@endif
            <a class="mt-4 inline-block text-sm underline" href="{{ route('admin.password.request') }}">Forgot your password?</a>
        </x-ui.card>
    </div>
</x-layouts.admin>
