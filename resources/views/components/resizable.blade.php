@props([
    'direction' => 'horizontal',
    'value' => 50,
    'min' => 10,
    'max' => 90,
    'step' => 2,
    'disabled' => false,
])

@php
    $direction = $direction === 'vertical' ? 'vertical' : 'horizontal';
    $min = is_numeric($min) ? min(100, max(0, (float) $min)) : 10;
    $max = is_numeric($max) ? min(100, max($min, (float) $max)) : max($min, 90);
    $value = min($max, max($min, is_numeric($value) ? (float) $value : 50));
@endphp

<div x-as="resizable"
    data-direction="{{ $direction }}"
    data-resizable-value="{{ $value }}" data-resizable-min="{{ $min }}" data-resizable-max="{{ $max }}"
    data-resizable-step="{{ $step }}"
    @if (filter_var($disabled, FILTER_VALIDATE_BOOLEAN)) disabled @endif
    x-bind:style="{ '--resizable-first': $resizable.position + 'fr', '--resizable-second': (100 - $resizable.position) + 'fr' }"
    x-bind:data-dragging="$resizable.dragging ? 'true' : null"
    {{ $attributes->except(['x-as', 'data-direction', 'disabled', 'x-bind:style', 'x-bind:data-dragging'])
        ->style(['--resizable-first: '.$value.'fr', '--resizable-second: '.(100 - $value).'fr'])
        ->class([
            'grid h-full w-full min-h-0 min-w-0 overflow-hidden daisy-rounded-box border border-base-300 data-[dragging=true]:select-none',
            'data-[direction=horizontal]:grid-cols-[minmax(0,var(--resizable-first))_auto_minmax(0,var(--resizable-second))]',
            'data-[direction=vertical]:grid-rows-[minmax(0,var(--resizable-first))_auto_minmax(0,var(--resizable-second))]',
        ]) }}>
    {{ $slot }}
</div>
