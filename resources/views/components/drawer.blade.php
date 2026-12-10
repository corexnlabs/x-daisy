@props(['id', 'side' => 'start', 'open' => false, 'pinned' => null, 'label' => 'Toggle sidebar', 'closeLabel' => 'Close sidebar'])

@php
    use XDaisy\Support\Attributes;
    $panelId = $id.'-panel';
    $panelAttributes = Attributes::part($attributes, 'panel', $sidebar ?? null);
    $panelId = $panelAttributes->get('id') ?? $panelId;
    $hideTrigger = ['sm' => 'sm:hidden', 'md' => 'md:hidden', 'lg' => 'lg:hidden', 'xl' => 'xl:hidden', 'always' => 'hidden'][$pinned] ?? null;
    $pinClass = ([
        'sm' => 'sm:drawer-open',
        'md' => 'md:drawer-open',
        'lg' => 'lg:drawer-open',
        'xl' => 'xl:drawer-open',
        'always' => 'drawer-open',
    ][$pinned] ?? null);
@endphp

<div x-as="drawer" {{ Attributes::exceptPrefixed($attributes, 'toggle', 'panel', 'trigger', 'close', 'overlay', 'content')
    ->class(['drawer', 'drawer-end' => $side === 'end', $pinClass]) }}>
    <input type="checkbox" id="{{ $id }}" aria-controls="{{ $panelId }}" data-drawer-toggle
        @checked(filter_var($open, FILTER_VALIDATE_BOOLEAN))
        {{ Attributes::prefixed($attributes, 'toggle')->except(['type', 'id', 'aria-controls', 'checked', 'name'])->class('drawer-toggle peer')->merge(['aria-label' => $label]) }}>
    <div {{ Attributes::prefixed($attributes, 'content')->class('drawer-content') }}>
        <label for="{{ $id }}" {{ Attributes::part($attributes, 'trigger', $trigger ?? null)->except('for')->class(['drawer-button btn mb-3', $hideTrigger]) }}>
            {{ $trigger ?? $label }}
        </label>
        {{ $slot }}
    </div>
    <div class="drawer-side z-30 peer-checked:transition-[opacity]">
        <label for="{{ $id }}" aria-hidden="true"
            {{ Attributes::prefixed($attributes, 'overlay')->except(['for', 'aria-hidden'])->class('drawer-overlay') }}></label>
        <aside id="{{ $panelId }}" data-drawer-panel
            {{ $panelAttributes->except('id')->class('min-h-full w-72 max-w-[85vw] bg-base-200 p-4 text-base-content')->merge(['aria-label' => $label, 'tabindex' => '-1']) }}>
            <button type="button" data-drawer-close hidden
                {{ Attributes::part($attributes, 'close', $close ?? null)->except(['hidden', 'type'])->class('btn btn-sm mb-3') }}>{{ $close ?? $closeLabel }}</button>
            {{ $sidebar ?? '' }}
        </aside>
    </div>
</div>
