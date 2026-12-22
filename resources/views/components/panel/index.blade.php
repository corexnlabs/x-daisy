@props([
    'size' => 'md',
    'bordered' => true,
    'divided' => true,
    'collapsed' => false,
])

<div
    x-as="panel"
    wire:ignore.self
    @if (filter_var($collapsed, FILTER_VALIDATE_BOOLEAN)) collapsed @endif
    data-ui-panel="{{ $size }}"
    @if (filter_var($divided, FILTER_VALIDATE_BOOLEAN)) data-divided @endif
    x-bind:data-fullscreen="$panel.fullscreen || null"
    x-bind:data-collapsed="$panel.contentHidden || null"
    {{ $attributes->class([
        'daisy-card min-w-0 bg-base-100 text-base-content',
        'daisy-card-border' => filter_var($bordered, FILTER_VALIDATE_BOOLEAN),
    ])->merge(['tabindex' => '-1']) }}
>
    {{ $slot }}
</div>
