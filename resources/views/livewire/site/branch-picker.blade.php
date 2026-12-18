<div class="contents">
    <div class="md {{ $open ? 'on' : '' }}" role="dialog" aria-modal="true" aria-label="Choose your branch" @if (! $open) hidden @endif
         x-data x-on:keydown.escape.window="$wire.close()">
        <div class="mb">
            <h3>Where are you ordering from?</h3>
            <p class="soft" style="margin-top:6px;font-size:14px">Menu prices change slightly by branch.</p>
            @foreach ($branches as $b)
                <button type="button" class="pk" wire:click="pick('{{ $b->slug }}')" wire:key="pick-{{ $b->id }}"><b>{{ $b->name }}</b><span>{{ $b->address }}</span></button>
            @endforeach
            @if ($current)<button type="button" class="btn o sm" style="margin-top:14px" wire:click="close">Cancel</button>@endif
        </div>
    </div>
</div>
