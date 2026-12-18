<x-layouts.site path="/branches" title="Our branches in Jos | Fidian Chops" description="Fidian Chops branches in Jos: Old Airport, State Lowcost and Jenta Mekeri. Addresses, phone numbers, WhatsApp, maps and directions.">
@include('site.partials.page-head', ['title' => 'Three branches, one Jos kitchen.', 'lead' => 'Pick the branch nearest you. Its menu prices appear as you order, and the branch confirms delivery and sizes by phone.'])
<section><div class="wrap">@foreach ($branches as $i => $b)@include('site.partials.branch-card', ['b' => $b, 'i' => $i, 'h' => 'h2'])@endforeach</div></section>
</x-layouts.site>
