@php
    use App\Support\SiteContent as C;
    $controls = function () use ($branch) {};
@endphp
<div wire:poll.60s>
@if ($variant === 'page')
    <section style="padding:72px 0 40px"><div class="wrap">
        <div class="head" style="margin:0"><div><h1 style="font-size:clamp(36px,5vw,60px)">Order from the menu</h1><p class="soft" style="margin-top:14px;max-width:32rem">Prices shown for your branch. Items with a range come in different sizes or portions.</p></div></div>
        <div style="margin-top:24px">@include('livewire.site.partials.controls', ['placeholder' => 'Search jollof, cake, zobo…'])</div>
    </div></section>
    <section class="ash" style="padding:8px 0 96px"><div class="wrap">@include('livewire.site.partials.board')</div></section>
@else
    <section class="ash" id="mb"><div class="wrap">
        <div class="head"><div><h2>The menu board</h2><p class="soft" style="margin-top:12px">Prices shown for your branch. Items with a range come in different sizes or portions.</p></div>@include('livewire.site.partials.controls', ['placeholder' => 'Search the menu'])</div>
        @include('livewire.site.partials.board')
    </div></section>
@endif
</div>
