@props(['name'])

<div
    x-as="tab-panel"
    name="{{ $name }}"
    role="tabpanel"
    x-show="$tabPanel.selected"
    x-cloak
    :class="{ 'block!': $tabPanel.selected }"
    {{ $attributes->class('daisy-tab-content border-base-300 bg-base-100 p-6') }}
>{{ $slot }}</div>
