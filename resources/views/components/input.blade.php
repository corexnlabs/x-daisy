@php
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
        'icon' => $icon ?? null,
        'iconStart' => $iconStart ?? null,
        'iconEnd' => $iconEnd ?? null,
        'badge' => $badge ?? null,
        'badgeStart' => $badgeStart ?? null,
        'badgeEnd' => $badgeEnd ?? null,
        'clearable' => $clearable ?? false,
        'clearIcon' => $clearIcon ?? null,
    ]);

    $color = $promoted['color'];
    $variant = $promoted['variant'];
    $size = $promoted['size'];
    $label = $promoted['label'];
    $labelEnd = $promoted['labelEnd'];
    $description = $promoted['description'];
    $descriptionEnd = $promoted['descriptionEnd'];
    $icon = $promoted['icon'];
    $iconStart = $promoted['iconStart'];
    $iconEnd = $promoted['iconEnd'];
    $badge = $promoted['badge'];
    $badgeStart = $promoted['badgeStart'];
    $badgeEnd = $promoted['badgeEnd'];
    $clearable = $promoted['clearable'];
    $clearIcon = $promoted['clearIcon'];

    $flag = function (mixed $value): bool {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    };

    $text = function (mixed $value): ?string {
        if ($value instanceof ComponentSlot || $value === null || $value === false || $value === '') {
            return null;
        }

        return (string) $value;
    };

    $labelSlot = $label instanceof ComponentSlot ? $label : null;
    $labelText = $labelSlot ? null : $text($label);
    $labelEndSlot = $labelEnd instanceof ComponentSlot ? $labelEnd : null;
    $labelEndText = $labelEndSlot ? null : $text($labelEnd);

    $descriptionSlot = $description instanceof ComponentSlot ? $description : null;
    $descriptionText = $descriptionSlot ? null : $text($description);
    $descriptionEndSlot = $descriptionEnd instanceof ComponentSlot ? $descriptionEnd : null;
    $descriptionEndText = $descriptionEndSlot ? null : $text($descriptionEnd);

    $startIconSlot = $icon instanceof ComponentSlot ? $icon : null;
    $startIconName = $startIconSlot ? null : ($text($icon) ?? $text($iconStart));
    $endIconSlot = $iconEnd instanceof ComponentSlot ? $iconEnd : null;
    $endIconName = $endIconSlot ? null : $text($iconEnd);

    $startBadgeSlot = $badge instanceof ComponentSlot ? $badge : null;
    $startBadgeText = $startBadgeSlot ? null : ($text($badge) ?? $text($badgeStart));
    $endBadgeSlot = $badgeEnd instanceof ComponentSlot ? $badgeEnd : null;
    $endBadgeText = $endBadgeSlot ? null : $text($badgeEnd);

    $hasLabel = $labelSlot || $labelText !== null || $labelEndSlot || $labelEndText !== null;
    $hasDescription = $descriptionSlot || $descriptionText !== null || $descriptionEndSlot || $descriptionEndText !== null;
    $isClearable = $flag($clearable);
    $clearIconName = $text($clearIcon) ?? 'x';
    $controlClasses = array_merge(
        Modifiers::input($text($color), $text($variant), $text($size)),
        ['w-full'],
    );

    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $labelEndAttributes = Attributes::prefixed($attributes, 'label-end');
    $descriptionAttributes = Attributes::prefixed($attributes, 'description');
    $descriptionEndAttributes = Attributes::prefixed($attributes, 'description-end');
    $startIconAttributes = Attributes::prefixed($attributes, 'icon-start', 'icon');
    $endIconAttributes = Attributes::prefixed($attributes, 'icon-end');
    $startBadgeAttributes = Attributes::prefixed($attributes, 'badge-start', 'badge');
    $endBadgeAttributes = Attributes::prefixed($attributes, 'badge-end');
    $clearAttributes = Attributes::prefixed($attributes, 'clear');
    $attributes = Attributes::exceptPrefixed(
        $attributes,
        'label',
        'label-end',
        'description',
        'description-end',
        'icon',
        'icon-start',
        'icon-end',
        'badge',
        'badge-start',
        'badge-end',
        'clear',
    );
@endphp

@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'label' => null,
    'labelEnd' => null,
    'description' => null,
    'descriptionEnd' => null,
    'icon' => null,
    'iconStart' => null,
    'iconEnd' => null,
    'badge' => null,
    'badgeStart' => null,
    'badgeEnd' => null,
    'clearable' => false,
    'clearIcon' => null,
])

<fieldset x-as="input" {{ $attributes->class('fieldset w-full') }}>
    @if ($hasLabel)
        <legend class="fieldset-legend me-0 w-full">
            @if ($labelSlot)
                {{ $labelSlot }}
            @elseif ($labelText !== null)
                <span {{ $labelAttributes }}>{{ $labelText }}</span>
            @endif
            @if ($labelEndSlot)
                {{ $labelEndSlot }}
            @elseif ($labelEndText !== null)
                <span {{ $labelEndAttributes }}>{{ $labelEndText }}</span>
            @endif
        </legend>
    @endif

    <label class="{{ implode(' ', $controlClasses) }}" :class="{ 'input-error': $input.invalid }">
        @if ($startIconSlot)
            {{ $startIconSlot }}
        @elseif ($startIconName)
            <x-ui::icon :name="$startIconName" :attributes="$startIconAttributes" />
        @endif
        @if ($startBadgeSlot)
            {{ $startBadgeSlot }}
        @elseif ($startBadgeText !== null)
            <x-ui::badge :attributes="$startBadgeAttributes">{{ $startBadgeText }}</x-ui::badge>
        @endif
        {{ $slot }}
        @if ($endBadgeSlot)
            {{ $endBadgeSlot }}
        @elseif ($endBadgeText !== null)
            <x-ui::badge :attributes="$endBadgeAttributes">{{ $endBadgeText }}</x-ui::badge>
        @endif
        @if ($endIconSlot)
            {{ $endIconSlot }}
        @elseif ($endIconName)
            <x-ui::icon :name="$endIconName" :attributes="$endIconAttributes" />
        @endif
        @if ($isClearable)
            <button
                type="button"
                @click="$input.clear()"
                :disabled="$input.value === ''"
                {{ $clearAttributes->class('btn btn-ghost btn-xs btn-square')->merge(['aria-label' => 'Clear']) }}
            >
                @if ($clearIconName === 'x')
                    <x-ui::icon name="x" />
                @else
                    <x-ui::icon :name="$clearIconName" />
                @endif
            </button>
        @endif
    </label>

    <div
        class="flex w-full items-center justify-between gap-2"
        @unless ($hasDescription) x-show="$input.invalid" x-cloak @endunless
    >
        <div>
            <p class="text-error" x-show="$input.invalid" x-cloak x-text="$input.errorMessage || 'Invalid'"></p>
            @if ($descriptionSlot)
                <div x-show="!$input.invalid" {{ $descriptionAttributes->class('label') }}>
                    {{ $descriptionSlot }}
                </div>
            @elseif ($descriptionText !== null)
                <p x-show="!$input.invalid" {{ $descriptionAttributes->class('label') }}>{{ $descriptionText }}</p>
            @endif
        </div>
        @if ($descriptionEndSlot)
            <div {{ $descriptionEndAttributes->class('label') }}>
                {{ $descriptionEndSlot }}
            </div>
        @elseif ($descriptionEndText !== null)
            <p {{ $descriptionEndAttributes->class('label') }}>{{ $descriptionEndText }}</p>
        @endif
    </div>
</fieldset>
