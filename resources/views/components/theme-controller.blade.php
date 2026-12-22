@props(['theme', 'label', 'type' => 'checkbox'])

<input type="{{ $type === 'radio' ? 'radio' : 'checkbox' }}" value="{{ $theme }}"
    {{ $attributes->except(['type', 'value'])->class('daisy-theme-controller')->merge(['aria-label' => $label]) }}>
