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
    'maxSelectionShown' => null,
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
        'maxSelectionShown' => $maxSelectionShown ?? null,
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
    $selectionSlot = $filled($selection ?? null) ? $selection : null;
    $prependSlot = $filled($prepend ?? null) ? $prepend : null;
    $appendSlot = $filled($append ?? null) ? $append : null;
    $searchSlot = $filled($search ?? null) ? $search : null;
    $emptySlot = $filled($empty ?? null) ? $empty : null;
    $showSearch = $isSearchable || $searchSlot !== null;

    $rawCap = $promoted['maxSelectionShown'];
    $selectionCap = is_int($rawCap)
        ? ($rawCap >= 0 ? $rawCap : null)
        : (is_string($rawCap) && preg_match('/^\d+$/', $rawCap) === 1 ? (int) $rawCap : null);
    $itemVisible = $selectionCap === null ? 'true' : 'index < '.$selectionCap;
    $moreVisible = $selectionCap === null ? 'false' : '$select.selectedCount > '.$selectionCap;
    $moreCount = $selectionCap === null ? '0' : '$select.selectedCount - '.$selectionCap;

    $triggerClasses = array_merge(
        Modifiers::input($text($promoted['color']), $text($promoted['variant']), $text($promoted['size'])),
        ['flex', 'w-full', 'min-w-0', 'cursor-pointer', 'items-center', 'gap-2', 'text-left'],
        $isMultiple ? ['h-auto', 'min-h-10', 'py-2'] : [],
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
    $errorId = $id.'-error';
@endphp

<fieldset
    data-combobox
    x-as="select"
    @if ($isMultiple) multiple @endif
    @if ($isDisabled) disabled @endif
    @if ($filterText !== null) filter="{{ $filterText }}" @endif
    :class="{ 'dropdown-open': $select.open }"
    @click.outside="if ($select.open) { $select.hide(); $select.clearSearch() }"
    @keydown="
        const key = $event.key;
        const trigger = $el.querySelector('[data-combobox-trigger]');
        const movable = function () {
            return Array.from($el.querySelectorAll('[role=option]')).filter(function (option) {
                return option.offsetParent !== null && !option.disabled;
            });
        };
        if (key === 'Escape' && $select.open) {
            $event.preventDefault();
            $event.stopPropagation();
            $select.hide();
            $select.clearSearch();
            trigger?.focus();
            return;
        }
        if (key === 'Enter' && $event.target === trigger) {
            $event.preventDefault();
            $select.toggleOpen();
            return;
        }
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(key)) return;
        $event.preventDefault();
        const wasOpen = $select.open;
        if (!wasOpen) $select.show();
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
    {{ $hostAttributes->class(['fieldset', 'dropdown', 'w-full']) }}
>
    @include('x-ui::partials.field-legend')

    <button
        type="button"
        data-combobox-trigger
        @if ($isDisabled) disabled @endif
        aria-haspopup="listbox"
        aria-controls="{{ $listboxId }}"
        :aria-expanded="$select.open ? 'true' : 'false'"
        :aria-invalid="$select.invalid ? 'true' : 'false'"
        :aria-describedby="$select.invalid ? '{{ $errorId }}' : null"
        :disabled="$select.disabled"
        @click="$select.toggleOpen()"
        {{ new Illuminate\View\ComponentAttributeBag(['class' => implode(' ', $triggerClasses)]) }}
        :class="{ 'input-error': $select.invalid }"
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
                        <span x-show="$select.selectedOption?.selectionCustom" class="block truncate" x-html="$select.selectedOption?.selection"></span>
                        <span x-show="!$select.selectedOption?.selectionCustom" class="block truncate" x-text="$select.selectedOption?.label"></span>
                    </span>
                    <span x-show="$select.multiple && $select.hasSelection" class="flex min-w-0 flex-wrap items-center gap-1">
                        <template x-for="(option, index) in $select.selectedOptions" :key="option.value">
                            <span class="inline-flex min-w-0 max-w-full" x-show="{{ $itemVisible }}" :class="option.selectionCustom ? '' : 'badge badge-sm badge-neutral badge-soft'">
                                <span x-show="option.selectionCustom" x-html="option.selection"></span>
                                <span x-show="!option.selectionCustom" class="truncate" x-text="option.label"></span>
                            </span>
                        </template>
                        <span class="badge badge-sm badge-ghost shrink-0" x-show="{{ $moreVisible }}" x-text="'+' + ({{ $moreCount }})"></span>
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

    <div
        class="dropdown-content z-20 mt-1 w-full rounded-box border border-base-300 bg-base-100 p-2 shadow"
        x-show="$select.open"
        x-cloak
    >
        @if ($showSearch)
            <div class="mb-2">
                @if ($searchSlot)
                    {{ $searchSlot }}
                @else
                    <input
                        type="search"
                        data-combobox-search
                        class="input input-sm w-full"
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
            class="menu max-h-72 w-full overflow-y-auto p-0"
        >
            {{ $slot }}
        </ul>

        <div
            class="px-3 py-6 text-center text-sm text-base-content/50"
            x-show="$select.options.length === 0 || ($select.filter !== 'manual' && !$select.options.some(option => option.matchesQuery))"
            x-cloak
        >
            @if ($emptySlot)
                {{ $emptySlot }}
            @else
                No options found
            @endif
        </div>
    </div>

    <div
        class="flex w-full items-center justify-between gap-2"
        @unless ($hasDescription) x-show="$select.invalid" x-cloak @endunless
    >
        <div>
            <p id="{{ $errorId }}" class="text-error" x-show="$select.invalid" x-cloak x-text="$select.validationMessage || 'Invalid'"></p>
            @if ($descriptionSlot)
                <div x-show="!$select.invalid" {{ $descriptionAttributes->class('label') }}>
                    {{ $descriptionSlot }}
                </div>
            @elseif ($descriptionText !== null)
                <p x-show="!$select.invalid" {{ $descriptionAttributes->class('label') }}>{{ $descriptionText }}</p>
            @endif
        </div>
        @if ($descriptionEndSlot)
            <div {{ $descriptionEndAttributes->class('label') }}>{{ $descriptionEndSlot }}</div>
        @elseif ($descriptionEndText !== null)
            <p {{ $descriptionEndAttributes->class('label') }}>{{ $descriptionEndText }}</p>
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
    ></select>
</fieldset>
