@props(['disabled' => false])

<button
    type="button"
    x-as="dropdown-trigger"
    @disabled($disabled)
    aria-haspopup="menu"
    :aria-expanded="$dropdown.open ? 'true' : 'false'"
    {{ $attributes->class('btn') }}
>{{ $slot }}</button>
