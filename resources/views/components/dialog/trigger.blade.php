@props(['disabled' => false, 'size' => null])

<button
    type="button"
    x-as="dialog-trigger"
    @disabled($disabled)
    aria-haspopup="dialog"
    :aria-expanded="$dialog.open ? 'true' : 'false'"
    {{ $attributes->class(['daisy-btn', \XDaisy\Support\Modifiers::sizeClass('daisy-btn', $size)]) }}
>{{ $slot }}</button>
