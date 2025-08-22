@props([
    'action',
    'target',
    'label',
    'class' => '',
    'disabled' => false
])

<button
    wire:click="{{ $action }}"
    wire:target="{{ $target }}"
    wire:loading.attr="disabled"
    {{ $attributes->merge(['class' => "inline-flex items-center $class", 'disabled' => $disabled]) }}
>
    <span wire:loading.remove wire:target="{{ $target }}">
        {{ $label }}
    </span>
    <span wire:loading wire:target="{{ $target }}" class="inline-flex items-center">
        <x-loading-spinner size="sm" class="mr-2" />
    </span>
</button>