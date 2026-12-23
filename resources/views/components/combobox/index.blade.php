@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'label' => null,
    'labelEnd' => null,
    'description' => null,
    'descriptionEnd' => null,
    'placeholder' => 'Select an option',
    'multiple' => false,
    'searchable' => false,
    'disabled' => false,
    'filter' => null,
    'endpoint' => null,
    'searchDebounce' => null,
    'minSearchLength' => null,
    'maxSelectionShown' => null,
    'mode' => 'adaptive',
    'breakpoint' => null,
])

@php
    use Illuminate\Support\Str;
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'color' => $color ?? null,
        'variant' => $variant ?? null,
        'size' => $size ?? null,
        'label' => $label ?? null,
        'labelEnd' => $labelEnd ?? null,
        'description' => $description ?? null,
        'descriptionEnd' => $descriptionEnd ?? null,
        'placeholder' => $placeholder ?? null,
        'multiple' => $multiple ?? false,
        'searchable' => $searchable ?? false,
        'disabled' => $disabled ?? false,
        'filter' => $filter ?? null,
        'endpoint' => $endpoint ?? null,
        'searchDebounce' => $searchDebounce ?? null,
        'minSearchLength' => $minSearchLength ?? null,
        'maxSelectionShown' => $maxSelectionShown ?? null,
        'mode' => $mode ?? 'adaptive',
        'breakpoint' => $breakpoint ?? null,
    ]);

    $text = function (mixed $value): ?string {
        if ($value instanceof ComponentSlot || $value === null || $value === false || $value === '') {
            return null;
        }

        return (string) $value;
    };

    $flag = function (mixed $value): bool {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    };

    $filled = function (mixed $value): bool {
        return $value instanceof ComponentSlot && $value->isNotEmpty();
    };

    $label = $promoted['label'];
    $labelEnd = $promoted['labelEnd'];
    $description = $promoted['description'];
    $descriptionEnd = $promoted['descriptionEnd'];

    $labelSlot = $label instanceof ComponentSlot ? $label : null;
    $labelText = $labelSlot ? null : $text($label);
    $labelEndSlot = $labelEnd instanceof ComponentSlot ? $labelEnd : null;
    $labelEndText = $labelEndSlot ? null : $text($labelEnd);
    $descriptionSlot = $description instanceof ComponentSlot ? $description : null;
    $descriptionText = $descriptionSlot ? null : $text($description);
    $descriptionEndSlot = $descriptionEnd instanceof ComponentSlot ? $descriptionEnd : null;
    $descriptionEndText = $descriptionEndSlot ? null : $text($descriptionEnd);
    $placeholderText = $text($promoted['placeholder']) ?? 'Select an option';
    $hasLabel = $labelSlot || $labelText !== null || $labelEndSlot || $labelEndText !== null;
    $hasDescription = $descriptionSlot || $descriptionText !== null || $descriptionEndSlot || $descriptionEndText !== null;
    $isMultiple = $flag($promoted['multiple']);
    $isSearchable = $flag($promoted['searchable']);
    $isDisabled = $flag($promoted['disabled']);
    $filterText = $text($promoted['filter']);
    $endpointUrl = trim($text($promoted['endpoint']) ?? '');
    $remote = $endpointUrl !== '';
    $modeText = strtolower(trim($text($promoted['mode']) ?? 'adaptive'));
    $mode = in_array($modeText, ['adaptive', 'dropdown', 'dialog'], true) ? $modeText : 'adaptive';
    $breakpointText = $text($promoted['breakpoint']);
    $selectionSlot = $filled($selection ?? null) ? $selection : null;
    $prependSlot = $filled($prepend ?? null) ? $prepend : null;
    $appendSlot = $filled($append ?? null) ? $append : null;
    $searchSlot = $filled($search ?? null) ? $search : null;
    $emptySlot = $filled($empty ?? null) ? $empty : null;
    $loadingSlot = $filled($loading ?? null) ? $loading : null;
    $loadErrorSlot = $filled($loadError ?? null) ? $loadError : null;
    $showSearch = $remote || $isSearchable || $searchSlot !== null;
    $showEmpty = $remote
        ? "\$select.remote.status === 'ready' && !\$select.remote.options.length"
        : "\$select.options.length === 0 || (\$select.filter !== 'manual' && !\$select.options.some(option => option.matchesQuery))";

    $rawCap = $promoted['maxSelectionShown'];
    $selectionCap = is_int($rawCap)
        ? ($rawCap >= 0 ? $rawCap : null)
        : (is_string($rawCap) && preg_match('/^\d+$/', $rawCap) === 1 ? (int) $rawCap : null);
    $itemVisible = $selectionCap === null ? 'true' : 'index < '.$selectionCap;
    $moreVisible = $selectionCap === null ? 'false' : '$select.selectedCount > '.$selectionCap;
    $moreCount = $selectionCap === null ? '0' : '$select.selectedCount - '.$selectionCap;

    $size = $text($promoted['size']);
    $searchSize = $text($attributes->get('search:size')) ?? $size ?? 'sm';
    $menuSize = $text($attributes->get('menu:size')) ?? $size;
    $badgeSize = $text($attributes->get('badge:size')) ?? Modifiers::compactSize($size) ?? 'sm';
    $badgeSizeClass = Modifiers::sizeClass('daisy-badge', $badgeSize);
    $panelButtonSize = Modifiers::sizeClass('daisy-btn', $size ?? 'sm');
    $selectedBadgeClasses = 'daisy-badge '.$badgeSizeClass.' daisy-badge-neutral daisy-badge-soft';
    $attributes = $attributes->except(['search:size', 'menu:size', 'badge:size']);

    $triggerClasses = array_merge(
        Modifiers::input($text($promoted['color']), $text($promoted['variant']), $size),
        ['flex', 'w-full', 'min-w-0', 'cursor-pointer', 'items-center', 'gap-2', 'text-left'],
        $isMultiple ? ['h-auto', ...($size === null ? ['min-h-10', 'py-2'] : ['min-h-(--daisy-size)', 'py-0.5'])] : [],
    );

    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $labelEndAttributes = Attributes::prefixed($attributes, 'label-end');
    $descriptionAttributes = Attributes::prefixed($attributes, 'description');
    $descriptionEndAttributes = Attributes::prefixed($attributes, 'description-end');
    $attributes = Attributes::exceptPrefixed($attributes, 'label', 'label-end', 'description', 'description-end');
    [$hostAttributes, $controlAttributes] = Attributes::partition($attributes);
    $controlNames = ['name', 'required', 'form', 'autocomplete'];
    $hostAttributes = $hostAttributes->merge($controlAttributes->except($controlNames)->getAttributes());
    $controlAttributes = $controlAttributes->only($controlNames);

    $id = $hostAttributes->get('id');
    if (! is_string($id) || $id === '') {
        $id = 'combobox-'.str_replace('-', '', (string) Str::uuid());
        $hostAttributes = $hostAttributes->merge(['id' => $id]);
    }
    $listboxId = $id.'-listbox';
    $titleId = $id.'-title';
    $errorId = $id.'-error';
@endphp

<fieldset
    data-combobox
    x-as="select"
    @if ($isMultiple) multiple @endif
    @if ($isDisabled) disabled @endif
    @if ($filterText !== null) filter="{{ $filterText }}" @endif
    @if ($remote)
        endpoint="{{ $endpointUrl }}"
        @if ($promoted['searchDebounce'] !== null) search-debounce="{{ $promoted['searchDebounce'] }}" @endif
        @if ($promoted['minSearchLength'] !== null) min-search-length="{{ $promoted['minSearchLength'] }}" @endif
    @endif
    {{ $hostAttributes->class(['daisy-fieldset', 'w-full', 'min-w-0', 'grid-cols-1']) }}
>
    @include('x-ui::partials.field-legend')

    <div
        class="w-full"
        x-as="overlay"
        mode="{{ $mode }}"
        @if ($breakpointText !== null) breakpoint="{{ $breakpointText }}" @endif
        x-effect="if ($select.open !== $overlay.open) { if ($select.open) $overlay.show(); else $overlay.hide(); }"
        @input.stop
        @change.stop
        @overlaychange="if ($event.detail.open) { $select.show(); } else { $select.hide(); $select.clearSearch(); }"
        @keydown="
            const key = $event.key;
            if ($event.target.matches('input[type=search]') && ['Home', 'End'].includes(key)) return;
            const movable = function () {
                return Array.from($el.querySelectorAll('[role=option]')).filter(function (option) {
                    return option.offsetParent !== null && !option.disabled;
                });
            };
            if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(key)) return;
            $event.preventDefault();
            const wasOpen = $select.open || $overlay.open;
            if (!wasOpen) {
                $overlay.show();
                $select.show();
            }
            $nextTick(function () {
                const items = movable();
                if (items.length === 0) return;
                const current = items.indexOf(document.activeElement);
                const last = items.length - 1;
                let next = 0;
                if (key === 'End' || (!wasOpen && key === 'ArrowUp')) next = last;
                else if (key === 'Home' || (!wasOpen && key === 'ArrowDown') || (key === 'ArrowDown' && current === -1)) next = 0;
                else if (key === 'ArrowDown') next = Math.min(last, current + 1);
                else next = Math.max(0, current === -1 ? last : current - 1);
                items[next].focus();
            });
        "
    >
    <button
        type="button"
        data-combobox-trigger
        x-as="overlay-trigger"
        @if ($isDisabled) disabled @endif
        aria-controls="{{ $listboxId }}"
        :aria-haspopup="$overlay.presentation === 'dialog' ? 'dialog' : 'listbox'"
        :aria-expanded="$overlay.open ? 'true' : 'false'"
        :aria-invalid="$select.invalid ? 'true' : 'false'"
        :aria-describedby="$select.invalid ? '{{ $errorId }}' : null"
        :disabled="$select.disabled"
        {{ new Illuminate\View\ComponentAttributeBag(['class' => implode(' ', $triggerClasses)]) }}
        :class="{ 'daisy-input-error': $select.invalid }"
    >
        @if ($prependSlot)
            <span class="inline-flex shrink-0 items-center opacity-70">{{ $prependSlot }}</span>
        @endif

        <span class="min-w-0 grow text-left">
            @if ($selectionSlot)
                {{ $selectionSlot }}
            @else
                <span data-combobox-values>
                    <span x-show="!$select.hasSelection" data-combobox-placeholder class="block truncate text-base-content/50">{{ $placeholderText }}</span>
                    <span x-show="!$select.multiple && $select.hasSelection" class="block min-w-0">
                        <span x-show="$select.selectedOption?.selectionCustom" class="block truncate"
                            x-html="$select.selectedOption?.selectionCustom ? $select.selectedOption.selection : ''"></span>
                        <span x-show="!$select.selectedOption?.selectionCustom" class="block truncate" x-text="$select.selectedOption?.label"></span>
                    </span>
                    <span x-show="$select.multiple && $select.hasSelection" class="flex min-w-0 flex-wrap items-center gap-1">
                        <template x-for="(option, index) in $select.selectedOptions" :key="option.value">
                            <span class="inline-flex min-w-0 max-w-full" x-show="{{ $itemVisible }}" :class="option.selectionCustom ? '' : @js($selectedBadgeClasses)">
                                <span x-show="option.selectionCustom" x-html="option.selectionCustom ? option.selection : ''"></span>
                                <span x-show="!option.selectionCustom" class="truncate" x-text="option.label"></span>
                            </span>
                        </template>
                        <span @class(['daisy-badge daisy-badge-ghost shrink-0', $badgeSizeClass]) x-show="{{ $moreVisible }}" x-text="'+' + ({{ $moreCount }})"></span>
                    </span>
                </span>
            @endif
        </span>

        <span class="ms-auto inline-flex shrink-0 items-center gap-1 opacity-70">
            @if ($appendSlot)
                {{ $appendSlot }}
            @else
                <x-ui::icon name="chevron-down" />
            @endif
        </span>
    </button>

    <dialog
        x-as="overlay-panel"
        anchored
        wire:ignore.self
        aria-labelledby="{{ $titleId }}"
        :class="$overlay.presentation === 'dialog' ? 'daisy-modal' : 'm-0 w-full max-w-none daisy-rounded-box border border-base-300 bg-base-100 p-2 shadow'"
    >
        <div :class="$overlay.presentation === 'dialog' ? 'daisy-modal-box' : ''">
            <header class="mb-3 flex items-center justify-between gap-3" x-show="$overlay.presentation === 'dialog'" x-cloak>
                <h2 id="{{ $titleId }}" class="min-w-0 truncate text-lg font-semibold">
                    @if ($labelSlot)
                        {{ $labelSlot }}
                    @elseif ($labelText !== null)
                        {{ $labelText }}
                    @else
                        {{ $placeholderText }}
                    @endif
                </h2>
                <button type="button" data-combobox-close @class(['daisy-btn daisy-btn-ghost daisy-btn-square', $panelButtonSize]) aria-label="Close" @click="$overlay.close()">
                    <x-ui::icon name="x" />
                </button>
            </header>

            @if ($showSearch)
                <div class="mb-2">
                    @if ($searchSlot)
                        {{ $searchSlot }}
                    @else
                        <input
                            type="search"
                            data-combobox-search
                            @class(['daisy-input w-full', Modifiers::sizeClass('daisy-input', $searchSize)])
                            placeholder="Search options"
                            autocomplete="off"
                            aria-label="Search options"
                            x-model="$select.query"
                            @keydown.enter.prevent
                        />
                    @endif
                </div>
            @endif

            <ul
                id="{{ $listboxId }}"
                role="listbox"
                :aria-multiselectable="$select.multiple ? 'true' : 'false'"
                @if ($remote) x-bind:aria-busy="($select.remote.status === 'loading').toString()" @endif
                @class(['daisy-menu max-h-72 w-full overflow-y-auto p-0', Modifiers::sizeClass('daisy-menu', $menuSize)])
            >
                @if ($remote)
                    <template x-for="result in $select.remote.options" x-bind:key="result.value">
                        <x-ui::combobox.option row:x-bind:data-x-option-value="result.value" row:x-bind:label="result.label"
                            row:x-bind:description="result.description" row:x-bind:disabled="result.disabled">
                            <span x-text="result.label"></span>
                            <x-slot:description><span x-text="result.description"></span></x-slot:description>
                        </x-ui::combobox.option>
                    </template>
                @else
                    {{ $slot }}
                @endif
            </ul>

            @if ($remote)
                <div role="status" class="px-3 py-6 text-center text-sm text-base-content/50"
                    x-show="$select.remote.status === 'minimum'" x-cloak
                    x-text="'Type at least ' + $select.remote.minSearchLength + ($select.remote.minSearchLength === 1 ? ' character.' : ' characters.')"></div>
                <div role="status" class="px-3 py-6 text-center text-sm text-base-content/70"
                    x-show="$select.remote.status === 'loading'" x-cloak>
                    {{ $loadingSlot ?? 'Loading options…' }}
                </div>
                <div class="grid justify-items-center gap-2 px-3 py-6 text-center text-sm"
                    x-show="$select.remote.status === 'error'" x-cloak>
                    <div role="status">{{ $loadErrorSlot ?? 'Options could not be loaded.' }}</div>
                    <x-ui::button :size="$size ?? 'xs'" variant="outline"
                        x-on:click="$select.remote.retry(); $el.closest('dialog')?.querySelector('[data-combobox-search]')?.focus()">Retry</x-ui::button>
                </div>
            @endif

            <div
                role="status"
                class="px-3 py-6 text-center text-sm text-base-content/50"
                x-show="{{ $showEmpty }}"
                x-cloak
            >
                @if ($emptySlot)
                    {{ $emptySlot }}
                @else
                    No options found
                @endif
            </div>

            @if ($isMultiple)
                <footer class="mt-3 flex justify-end" x-show="$overlay.presentation === 'dialog'" x-cloak>
                    <button type="button" data-combobox-done @class(['daisy-btn daisy-btn-primary', $panelButtonSize]) @click="$overlay.close()">Done</button>
                </footer>
            @endif
        </div>
        <button type="button" class="daisy-modal-backdrop cursor-pointer" x-show="$overlay.presentation === 'dialog'" x-cloak
            x-on:click="String($overlay.dismiss ?? '').toLowerCase() !== 'manual' && $overlay.close()">close</button>
    </dialog>
    </div>

    <div
        class="flex w-full items-center justify-between gap-2"
        @unless ($hasDescription) x-show="$select.invalid" x-cloak @endunless
    >
        <div class="min-w-0">
            <p id="{{ $errorId }}" class="text-error" x-show="$select.invalid" x-cloak x-text="$select.validationMessage || 'Invalid'"></p>
            @if ($descriptionSlot)
                <div x-show="!$select.invalid" {{ $descriptionAttributes->class('daisy-label whitespace-normal') }}>
                    {{ $descriptionSlot }}
                </div>
            @elseif ($descriptionText !== null)
                <p x-show="!$select.invalid" {{ $descriptionAttributes->class('daisy-label whitespace-normal') }}>{{ $descriptionText }}</p>
            @endif
        </div>
        @if ($descriptionEndSlot)
            <div {{ $descriptionEndAttributes->class('daisy-label') }}>{{ $descriptionEndSlot }}</div>
        @elseif ($descriptionEndText !== null)
            <p {{ $descriptionEndAttributes->class('daisy-label') }}>{{ $descriptionEndText }}</p>
        @endif
    </div>

    <select
        x-as="select-control"
        hidden
        tabindex="-1"
        aria-hidden="true"
        @if ($isMultiple) multiple @endif
        @if ($isDisabled) disabled @endif
        {{ $controlAttributes }}
    >
        <template x-for="option in $select.formOptions" x-bind:key="option.value">
            <option x-bind:value="option.value" x-bind:disabled="option.disabled" x-text="option.label"></option>
        </template>
    </select>
</fieldset>
