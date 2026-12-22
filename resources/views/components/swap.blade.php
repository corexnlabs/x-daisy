@props(['label', 'variant' => null, 'checked' => false])

@php use XDaisy\Support\Attributes; @endphp

<label {{ Attributes::exceptPrefixed($attributes, 'input', 'on', 'off', 'indeterminate')->class([
    'daisy-swap', 'daisy-swap-rotate' => $variant === 'rotate', 'daisy-swap-flip' => $variant === 'flip',
]) }}>
    <input type="checkbox" @checked(filter_var($checked, FILTER_VALIDATE_BOOLEAN))
        {{ Attributes::prefixed($attributes, 'input')->except(['type', 'checked'])->merge(['aria-label' => $label]) }}>
    <span aria-hidden="true" {{ Attributes::part($attributes, 'on', $on ?? null)->class('daisy-swap-on') }}>{{ $on ?? '' }}</span>
    <span aria-hidden="true" {{ Attributes::part($attributes, 'off', $off ?? null)->class('daisy-swap-off') }}>{{ $off ?? $slot }}</span>
    @isset($indeterminate)
        <span aria-hidden="true" {{ Attributes::part($attributes, 'indeterminate', $indeterminate)->class('daisy-swap-indeterminate') }}>{{ $indeterminate }}</span>
    @endisset
</label>
