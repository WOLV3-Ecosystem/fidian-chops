<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Fidian Chops Admin' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500&family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-ash/60">
@auth
    @php $u = auth()->user(); @endphp
    <header class="sticky top-0 z-30 border-b border-line bg-warm/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-3">
            <a href="{{ route('admin.dashboard') }}" class="font-display text-xl">Fidian Chops <span class="font-sans text-xs font-semibold text-soft">Admin</span></a>
            <nav class="flex flex-wrap gap-1 text-sm font-semibold" aria-label="Admin">
                @can('orders.view')<a class="rounded-full px-3 py-1.5 hover:bg-ash" href="{{ route('admin.orders') }}">Orders</a>@endcan
                @if ($u->hasPermission(\App\Enums\Permission::MenuBranch) || $u->hasPermission(\App\Enums\Permission::MenuAvailability))<a class="rounded-full px-3 py-1.5 hover:bg-ash" href="{{ route('admin.menu') }}">Menu</a>@endif
                @if ($u->hasPermission(\App\Enums\Permission::BranchOpenClose) || $u->hasPermission(\App\Enums\Permission::BranchSettings))<a class="rounded-full px-3 py-1.5 hover:bg-ash" href="{{ route('admin.branch') }}">Branch</a>@endif
                @if ($u->hasPermission(\App\Enums\Permission::StaffAll) || $u->hasPermission(\App\Enums\Permission::StaffBranch))<a class="rounded-full px-3 py-1.5 hover:bg-ash" href="{{ route('admin.staff') }}">Staff</a>@endif
                @if ($u->hasPermission(\App\Enums\Permission::ReportsAll) || $u->hasPermission(\App\Enums\Permission::ReportsBranch))<a class="rounded-full px-3 py-1.5 hover:bg-ash" href="{{ route('admin.reports') }}">Reports</a>@endif
                @can('audit.view')<a class="rounded-full px-3 py-1.5 hover:bg-ash" href="{{ route('admin.audit') }}">Audit log</a>@endcan
            </nav>
            <div class="ml-auto flex items-center gap-3 text-sm">
                <span class="text-right leading-tight"><b>{{ $u->name }}</b><br><span class="text-xs text-soft">{{ $u->role->label() }}{{ $u->branch ? ' · '.$u->branch->short_name : '' }}</span></span>
                <a class="text-xs font-semibold underline" href="{{ route('admin.security') }}">Security</a>
                <a class="text-xs font-semibold underline" href="{{ route('admin.password') }}">Password</a>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<x-ui.button variant="ghost" type="submit" class="!py-1.5">Sign out</x-ui.button></form>
            </div>
        </div>
    </header>
@endauth
<main class="mx-auto max-w-6xl px-5 py-8">
    {{ $slot }}
</main>
@livewireScripts
</body>
</html>
