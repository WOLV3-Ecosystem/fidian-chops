@props(['label', 'name', 'type' => 'text'])
<label class="block text-sm font-semibold">
    {{ $label }}
    <input type="{{ $type }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-xl border border-line bg-warm px-3.5 py-2.5 text-sm font-normal']) }}>
    @error($name)<span class="mt-1 block text-xs font-normal text-brand">{{ $message }}</span>@enderror
</label>
