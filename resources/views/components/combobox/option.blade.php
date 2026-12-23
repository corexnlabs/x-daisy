@props([
    'value' => null,
    'label' => null,
    'description' => null,
    'keywords' => null,
    'disabled' => false,
    'selected' => false,
])

@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'value' => $value ?? null,
        'label' => $label ?? null,
        'description' => $description ?? null,
        'keywords' => $keywords ?? null,
        'disabled' => $disabled ?? false,
        'selected' => $selected ?? false,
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
    $description = $promoted['description'];
    $labelSlot = $label instanceof ComponentSlot ? $label : null;
    $labelText = $labelSlot ? null : $text($label);
    $descriptionSlot = $description instanceof ComponentSlot ? $description : null;
    $descriptionText = $descriptionSlot ? null : $text($description);
    $valueText = $text($promoted['value']);
    $keywordsText = $text($promoted['keywords']);
    $isDisabled = $flag($promoted['disabled']);
    $isSelected = $flag($promoted['selected']);
    $prependSlot = $filled($prepend ?? null) ? $prepend : null;
    $appendSlot = $filled($append ?? null) ? $append : null;
    $selectionSlot = $filled($selection ?? null) ? $selection : null;
    $rowSlot = $slot->isNotEmpty() ? $slot : ($labelSlot ?? null);
    $rowAttributes = Attributes::prefixed($attributes, 'row')->except([
        'x-as', 'value', 'label', 'description', 'keywords', 'disabled', 'selected', 'x-show', 'x-cloak',
    ]);
    $buttonAttributes = Attributes::exceptPrefixed($attributes, 'row');
@endphp

<li
    x-as="option"
    @if ($valueText !== null) value="{{ $valueText }}" @endif
    @if ($labelText !== null) label="{{ $labelText }}" @endif
    @if ($descriptionText !== null) description="{{ $descriptionText }}" @endif
    @if ($keywordsText !== null) keywords="{{ $keywordsText }}" @endif
    @if ($isDisabled) disabled @endif
    @if ($isSelected) selected @endif
    x-show="$select.filter === 'manual' || $option.matchesQuery"
    x-cloak
    {{ $rowAttributes }}
>
<button
    type="button"
    role="option"
    tabindex="-1"
    @if ($isDisabled) disabled @endif
    :aria-selected="$option.selected ? 'true' : 'false'"
    :aria-disabled="$option.disabled ? 'true' : 'false'"
    :disabled="$option.disabled"
    :class="{ 'daisy-menu-active': $option.selected }"
    @click="
        if ($option.disabled) return;
        $option.toggle();
        if (!$select.multiple) {
            $select.hide();
            $select.clearSearch();
            $el.closest('[data-combobox]')?.querySelector('[data-combobox-trigger]')?.focus();
        }
    "
    {{ $buttonAttributes->class('flex min-h-6 w-full items-center gap-2 text-left') }}
>
    @if ($prependSlot)
        <span data-x-option-affix class="inline-flex shrink-0 items-center">{{ $prependSlot }}</span>
    @endif

    <span class="min-w-0 flex-1">
        <span class="block truncate">
            @if ($rowSlot)
                {{ $rowSlot }}
            @elseif ($labelText !== null)
                {{ $labelText }}
            @elseif ($valueText !== null)
                {{ $valueText }}
            @endif
        </span>
        @if ($descriptionSlot || $descriptionText !== null)
            <span data-x-option-affix data-x-option-description class="block truncate text-[length:max(.6875rem,.875em)] text-base-content/60">
                @if ($descriptionSlot)
                    {{ $descriptionSlot }}
                @else
                    {{ $descriptionText }}
                @endif
            </span>
        @endif
    </span>

    @if ($appendSlot)
        <span data-x-option-affix class="inline-flex shrink-0 items-center">{{ $appendSlot }}</span>
    @endif

    <span data-x-option-affix class="ms-auto inline-flex shrink-0" :class="$option.selected ? 'opacity-100' : 'opacity-0'">
        <x-ui::icon name="check" />
    </span>

    @if ($selectionSlot)
        <template data-x-option-selection>{{ $selectionSlot }}</template>
    @endif
</button>
</li>
