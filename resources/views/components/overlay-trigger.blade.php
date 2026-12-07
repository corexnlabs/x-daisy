@props(['disabled' => false])

<button
    type="button"
    x-as="overlay-trigger"
    @disabled($disabled)
    :aria-haspopup="$overlay.presentation === 'dialog' ? 'dialog' : 'menu'"
    :aria-expanded="$overlay.open ? 'true' : 'false'"
    {{ $attributes->class('btn') }}
>{{ $slot }}</button>
