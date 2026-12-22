@props(['flush' => false])

<div data-panel-body x-bind:hidden="$panel.contentHidden" x-bind:inert="$panel.collapsed"
    {{ $attributes->class(['min-h-0 min-w-0 flex-auto overflow-y-auto', 'p-0' => filter_var($flush, FILTER_VALIDATE_BOOLEAN)]) }}>
    {{ $slot }}
</div>
