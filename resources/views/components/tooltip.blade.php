@props(['text' => null, 'placement' => 'top'])

@php
    use XDaisy\Support\Attributes;

    $contentAttributes = Attributes::prefixed($attributes, 'content');
    if (isset($content)) {
        $contentAttributes = $content->attributes->merge($contentAttributes->getAttributes(), escape: false);
    }
    $contentAttributes = $contentAttributes->except(['role', 'hidden', 'data-tooltip-content']);
    $attributes = Attributes::exceptPrefixed($attributes, 'content')
        ->except(['x-as', 'data-ui-tooltip', 'data-tooltip-open']);
@endphp

<span x-as="tooltip" data-ui-tooltip {{ $attributes->class([
    'tooltip',
    'tooltip-top' => ! in_array($placement, ['right', 'bottom', 'left'], true),
    'tooltip-right' => $placement === 'right',
    'tooltip-bottom' => $placement === 'bottom',
    'tooltip-left' => $placement === 'left',
]) }}>
    @if (isset($content) || ($text !== null && $text !== ''))
        <span data-tooltip-content role="tooltip" hidden {{ $contentAttributes->class('tooltip-content') }}>
            @isset($content)
                {{ $content }}
            @else
                {{ $text }}
            @endisset
        </span>
    @endif
    {{ $slot }}
</span>
