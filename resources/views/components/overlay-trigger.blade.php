@props(['disabled' => false, 'size' => null])

<button
    type="button"
    x-as="overlay-trigger"
    data-ui-surface-trigger
    @disabled($disabled)
    :aria-haspopup="$overlay.presentation === 'dialog' ? 'dialog' : 'menu'"
    :aria-expanded="$overlay.open ? 'true' : 'false'"
    {{ $attributes->except('data-ui-surface-trigger')->class(['daisy-btn', \XDaisy\Support\Modifiers::sizeClass('daisy-btn', $size)]) }}
>{{ $slot }}</button>
