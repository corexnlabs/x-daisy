@props(['value' => 50, 'label' => 'Comparison position'])

@php
    use XDaisy\Support\Attributes;
    $value = max(0, min(100, (float) $value));
@endphp

<figure x-as="diff" {{ Attributes::exceptPrefixed($attributes, 'before', 'after', 'control')->class('daisy-diff min-h-28 focus-within:outline-2 focus-within:outline-primary') }}>
    <div {{ Attributes::part($attributes, 'before', $before ?? null)->class('daisy-diff-item-1') }}>{{ $before ?? '' }}</div>
    <div {{ Attributes::part($attributes, 'after', $after ?? null)->class('daisy-diff-item-2') }}>{{ $after ?? '' }}</div>
    <div aria-hidden="true" class="daisy-diff-resizer pointer-events-none min-w-0 max-w-none resize-none"
        style="width: {{ $value }}cqi" x-bind:style="{ width: $diff.position + 'cqi' }"></div>
    <input type="range" min="0" max="100" step="1" value="{{ $value }}" data-diff-control
        {{ Attributes::prefixed($attributes, 'control')->except(['type', 'min', 'max', 'step', 'value'])->class('absolute inset-x-0 top-1/2 z-10 m-0 h-10 w-full -translate-y-1/2 cursor-ew-resize opacity-0')->merge(['aria-label' => $label]) }}>
</figure>
