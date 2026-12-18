<div class="ctl">
    <button class="pill" type="button" x-data x-on:click="$dispatch('open-branch-picker')"><x-icon name="pin" style="color:var(--brand)" />{{ $branch?->name ?? 'Choose your branch' }}<svg class="ic" viewBox="0 0 24 24" style="width:14px"><path d="m6 9 6 6 6-6"/></svg></button>
    <div class="sbox"><x-icon name="sr" /><input type="search" wire:model.live.debounce.250ms="search" placeholder="{{ $placeholder }}" aria-label="Search the menu"></div>
</div>
