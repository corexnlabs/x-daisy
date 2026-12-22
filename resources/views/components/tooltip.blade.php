@props(['text' => null, 'placement' => 'top'])

@php
    use XDaisy\Support\Attributes;

    $placement = in_array($placement, ['right', 'bottom', 'left'], true) ? $placement : 'top';
    $contentAttributes = Attributes::prefixed($attributes, 'content');
    if (isset($content)) {
        $contentAttributes = $content->attributes->merge($contentAttributes->getAttributes(), escape: false);
    }
    $contentAttributes = $contentAttributes->except(['role', 'hidden', 'data-tooltip-content']);
    $attributes = Attributes::exceptPrefixed($attributes, 'content')
        ->except(['x-as', 'data-ui-tooltip', 'data-tooltip-open', 'data-ui-placement']);
@endphp

<span x-as="tooltip" data-ui-tooltip data-ui-placement="{{ $placement }}" {{ $attributes->class([
    'daisy-tooltip',
    'data-[tooltip-open]:[--daisy-tt-pos:0rem]',
    'daisy-tooltip-top' => $placement === 'top',
    'daisy-tooltip-right' => $placement === 'right',
    'daisy-tooltip-bottom' => $placement === 'bottom',
    'daisy-tooltip-left' => $placement === 'left',
]) }}>
    @if (isset($content) || ($text !== null && $text !== ''))
        <span data-tooltip-content role="tooltip" hidden {{ $contentAttributes->class('daisy-tooltip-content') }}>
            @isset($content)
                {{ $content }}
            @else
                {{ $text }}
            @endisset
        </span>
    @endif
    {{ $slot }}
</span>
