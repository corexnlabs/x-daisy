@props(['name', 'disabled' => false])

<button
    type="button"
    role="tab"
    x-as="tab"
    name="{{ $name }}"
    @disabled($disabled)
    @click="$tab.select()"
    :class="{ 'daisy-tab-active': $tab.selected }"
    :aria-selected="$tab.selected ? 'true' : 'false'"
    :tabindex="$tab.selected ? 0 : -1"
    {{ $attributes->class('daisy-tab') }}
>{{ $slot }}</button>
