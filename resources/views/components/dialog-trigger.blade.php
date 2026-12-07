@props(['disabled' => false])

<button
    type="button"
    x-as="dialog-trigger"
    @disabled($disabled)
    aria-haspopup="dialog"
    :aria-expanded="$dialog.open ? 'true' : 'false'"
    {{ $attributes->class('btn') }}
>{{ $slot }}</button>
