@props(['label', 'variant' => null, 'checked' => false])

@php use XDaisy\Support\Attributes; @endphp

<label {{ Attributes::exceptPrefixed($attributes, 'input', 'on', 'off', 'indeterminate')->class([
    'swap', 'swap-rotate' => $variant === 'rotate', 'swap-flip' => $variant === 'flip',
]) }}>
    <input type="checkbox" @checked(filter_var($checked, FILTER_VALIDATE_BOOLEAN))
        {{ Attributes::prefixed($attributes, 'input')->except(['type', 'checked'])->merge(['aria-label' => $label]) }}>
    <span aria-hidden="true" {{ Attributes::part($attributes, 'on', $on ?? null)->class('swap-on') }}>{{ $on ?? '' }}</span>
    <span aria-hidden="true" {{ Attributes::part($attributes, 'off', $off ?? null)->class('swap-off') }}>{{ $off ?? $slot }}</span>
    @isset($indeterminate)
        <span aria-hidden="true" {{ Attributes::part($attributes, 'indeterminate', $indeterminate)->class('swap-indeterminate') }}>{{ $indeterminate }}</span>
    @endisset
</label>
