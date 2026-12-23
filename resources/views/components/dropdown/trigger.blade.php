@props(['disabled' => false, 'size' => null])

<button
    type="button"
    x-as="dropdown-trigger"
    data-ui-surface-trigger
    @disabled($disabled)
    aria-haspopup="menu"
    :aria-expanded="$dropdown.open ? 'true' : 'false'"
    {{ $attributes->except('data-ui-surface-trigger')->class(['daisy-btn', \XDaisy\Support\Modifiers::sizeClass('daisy-btn', $size)]) }}
>{{ $slot }}</button>
