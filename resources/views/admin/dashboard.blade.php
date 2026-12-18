<x-layouts.admin title="Dashboard | Fidian Chops Admin">
    <h1 class="text-4xl">Welcome, {{ explode(' ', auth()->user()->name)[0] }}</h1>
    <p class="mt-1 text-soft">{{ auth()->user()->role->label() }}{{ auth()->user()->branch ? ' at '.auth()->user()->branch->name : ' · all branches' }}</p>
    <div class="mt-8 grid gap-4 md:grid-cols-{{ max(1, min(3, $stats->count())) }}">
        @foreach ($stats as $s)
            <x-ui.card>
                <h2 class="text-2xl">{{ $s['branch']->short_name }}</h2>
                <p class="mt-3 text-sm text-soft">Orders being worked on now</p>
                <p class="text-3xl font-display">{{ $s['live'] }}</p>
                @if ($showSales)
                    <p class="mt-3 text-sm text-soft">Paid today</p>
                    <p class="text-xl font-semibold">{{ $s['orders'] }} orders · ₦{{ number_format($s['sales']) }}</p>
                @endif
            </x-ui.card>
        @endforeach
    </div>
</x-layouts.admin>
