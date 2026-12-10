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
    'clearIcon' => 'x',
    'error' => null,
    'errorDisplay' => 'below',
    'errorIcon' => 'alert-circle',
    'validator' => false,
])

@php
    use Illuminate\Support\Str;
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $nativeKeys = [
        'accept', 'alt', 'autocomplete', 'autocapitalize', 'autofocus', 'capture', 'checked',
        'dirname', 'disabled', 'enterkeyhint', 'form', 'height', 'inputmode', 'list',
        'max', 'maxlength', 'min', 'minlength', 'multiple', 'name', 'pattern', 'placeholder',
        'readonly', 'required', 'spellcheck', 'src', 'step', 'tabindex', 'type', 'value', 'width',
    ];
    $part = fn (string $prefix, mixed $content = null) => Attributes::part($attributes, $prefix, $content);
    $generated = $slot->isEmpty();
    $nativeShorthand = $attributes->filter(fn ($value, $name) => in_array($name, $nativeKeys, true) || str_starts_with($name, 'aria-'));
    $forwardedNative = $part('native')->merge($nativeShorthand->getAttributes(), escape: false);

    $root = Attributes::exceptPrefixed(
        $attributes, 'control', 'native', 'label', 'label-end', 'description', 'description-end',
        'icon', 'icon-start', 'icon-end', 'badge', 'badge-start', 'badge-end', 'prepend', 'append',
        'clear', 'clear-action', 'clear-icon', 'error-action', 'error-icon', 'error-message',
    )->except(['x-as', 'data-input-feedback']);
    if ($generated) {
        $root = $root->except(array_keys($nativeShorthand->getAttributes()));
    }

    $baseId = $root->get('id') ?: ($generated ? $forwardedNative->get('id') : null) ?: 'input-'.Str::uuid();
    $labelAttributes = $part('label', $label);
    $controlId = $generated
        ? ($forwardedNative->get('id') ?: (string) $baseId.'-native')
        : ($labelAttributes->get('for') ?: (string) $baseId.'-native');
    $descriptionId = $part('description', $description)->get('id') ?: (string) $baseId.'-description';
    $descriptionEndId = $part('description-end', $descriptionEnd)->get('id') ?: (string) $baseId.'-description-end';
    $errorId = $part('error-message', $errorMessage ?? null)->get('id') ?: (string) $baseId.'-error';
    $hasLabel = $label !== null && $label !== false && $label !== '';
    $hasLabelEnd = $labelEnd !== null && $labelEnd !== false && $labelEnd !== '';
    $hasDescription = $description !== null && $description !== false && $description !== '';
    $hasDescriptionEnd = $descriptionEnd !== null && $descriptionEnd !== false && $descriptionEnd !== '';

    $errorValue = $error === true ? 'true' : (is_scalar($error) && $error !== false ? trim((string) $error) : null);
    $initialError = $errorValue !== null && ! in_array(strtolower($errorValue), ['false', '0', 'null', 'off', 'no'], true);
    $initialMessage = $initialError && ! in_array(strtolower($errorValue), ['', 'true', '1'], true)
        ? $errorValue
        : __('Invalid value.');

    $references = preg_split('/\s+/', trim((string) $forwardedNative->get('aria-describedby', '')), -1, PREG_SPLIT_NO_EMPTY);
    $initialErrorReference = $initialError && ! in_array($errorId, $references, true);
    $initialAriaInvalid = $initialError && ! $forwardedNative->has('aria-invalid');
    $describedBy = implode(' ', array_unique([
        ...$references,
        ...($hasDescription ? [$descriptionId] : []),
        ...($hasDescriptionEnd ? [$descriptionEndId] : []),
        ...($initialErrorReference ? [$errorId] : []),
    ]));

    $inlineError = in_array($errorDisplay, ['inline', 'both'], true);
    $belowError = $errorDisplay !== 'inline';
    $clearable = filter_var($clearable, FILTER_VALIDATE_BOOLEAN);
    $validator = filter_var($validator, FILTER_VALIDATE_BOOLEAN);
    $inputClasses = Modifiers::input($color, $variant, $size);
    $clearAttributes = Attributes::prefixed($attributes, 'clear', 'clear-action');
    $leadingIcon = $icon ?? $iconStart;
    $leadingBadge = $badge ?? $badgeStart;
@endphp

<div x-as="input" data-input-feedback @if ($initialError) error="{{ $errorValue }}" @endif
    {{ $root->class('grid w-full min-w-0 gap-1') }}>
    @if ($hasLabel || $hasLabelEnd)
        <div class="flex flex-wrap items-baseline justify-between gap-x-2">
            @if ($hasLabel)
                <label for="{{ $controlId }}" data-input-label
                    {{ $labelAttributes->except(['for', 'data-input-label'])->class('text-sm font-medium') }}>{{ $label }}</label>
            @endif
            @if ($hasLabelEnd)
                <span {{ $part('label-end', $labelEnd)->class('ms-auto text-sm text-base-content/70') }}>{{ $labelEnd }}</span>
            @endif
        </div>
    @endif

    <div data-input-shell
        @if ($initialError) data-input-invalid="true" @endif
        x-bind:data-input-invalid="$input.errorVisible ? 'true' : null"
        {{ $part('control')->except(['data-input-shell', 'data-input-invalid', 'x-bind:data-input-invalid'])->class([
            ...$inputClasses,
            'w-full min-w-0 [&>input]:min-w-0 [&>input]:flex-1',
            'validator' => $validator,
            'data-[input-invalid=true]:input-error!',
        ]) }}>
        @isset($prepend)
            <div data-input-accessory {{ $part('prepend', $prepend)->class('inline-flex shrink-0 items-center') }}>{{ $prepend }}</div>
        @else
            @if ($leadingIcon instanceof ComponentSlot)
                <span data-input-accessory {{ $part('icon', $leadingIcon)->class('inline-flex shrink-0 items-center') }}>{{ $leadingIcon }}</span>
            @elseif ($leadingIcon)
                <x-ui::icon :name="$leadingIcon" :attributes="Attributes::prefixed($attributes, 'icon-start', 'icon')" />
            @endif
            @if ($leadingBadge instanceof ComponentSlot)
                <span data-input-accessory {{ $part('badge', $leadingBadge)->class('inline-flex shrink-0 items-center') }}>{{ $leadingBadge }}</span>
            @elseif ($leadingBadge !== null && $leadingBadge !== '')
                <x-ui::badge :attributes="Attributes::prefixed($attributes, 'badge-start', 'badge')">{{ $leadingBadge }}</x-ui::badge>
            @endif
        @endisset

        @if ($generated)
            <input id="{{ $controlId }}" data-input-control
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($initialAriaInvalid) aria-invalid="true" data-input-initial-invalid @endif
                @if ($initialErrorReference) data-input-initial-error="{{ $errorId }}" @endif
                {{ $forwardedNative->except(['id', 'aria-describedby', 'data-input-control'])->merge(['type' => 'text']) }}>
        @else
            {{ $slot }}
        @endif

        @isset($append)
            <div data-input-accessory {{ $part('append', $append)->class('inline-flex shrink-0 items-center') }}>{{ $append }}</div>
        @else
            @if ($iconEnd instanceof ComponentSlot)
                <span data-input-accessory {{ $part('icon-end', $iconEnd)->class('inline-flex shrink-0 items-center') }}>{{ $iconEnd }}</span>
            @elseif ($iconEnd)
                <x-ui::icon :name="$iconEnd" :attributes="$part('icon-end')" />
            @endif
            @if ($badgeEnd instanceof ComponentSlot)
                <span data-input-accessory {{ $part('badge-end', $badgeEnd)->class('inline-flex shrink-0 items-center') }}>{{ $badgeEnd }}</span>
            @elseif ($badgeEnd !== null && $badgeEnd !== '')
                <x-ui::badge :attributes="$part('badge-end')">{{ $badgeEnd }}</x-ui::badge>
            @endif
        @endisset

        @if ($clearable)
            <button type="button" disabled x-bind:disabled="!$input.writable || $input.value === ''"
                x-on:click="$input.clear({ focus: true })"
                {{ $clearAttributes->except(['type', 'disabled'])->class('btn btn-ghost btn-xs btn-square shrink-0')->merge(['aria-label' => __('Clear')]) }}>
                @if ($clearIcon instanceof ComponentSlot)
                    <span {{ $part('clear-icon', $clearIcon)->class('inline-flex items-center') }}>{{ $clearIcon }}</span>
                @else
                    <x-ui::icon :name="$clearIcon ?: 'x'" :attributes="$part('clear-icon')" />
                @endif
            </button>
        @endif

        @if ($inlineError)
            <span class="relative inline-flex size-6 shrink-0 items-center justify-center rounded-field text-error"
                @unless ($initialError) hidden @endunless x-bind:hidden="!$input.errorVisible">
                @if ($errorIcon instanceof ComponentSlot)
                    <span aria-hidden="true" {{ $part('error-icon', $errorIcon)->except('aria-hidden')->class('inline-flex items-center') }}>{{ $errorIcon }}</span>
                @elseif (! $errorIcon || $errorIcon === 'alert-circle')
                    <x-ui::icon name="alert-circle" :attributes="$part('error-icon')->class('size-4')" />
                @else
                    <x-ui::icon :name="$errorIcon" :attributes="$part('error-icon')->class('size-4')" />
                @endif
                <button type="button" hidden x-bind:hidden="!$input.reportable" x-on:click="$input.showError()"
                    {{ $part('error-action')->except(['type', 'hidden'])->class('absolute inset-0 cursor-pointer rounded-field focus-visible:outline-2 focus-visible:outline-offset-1')->merge([
                        'aria-label' => __('Show validation error'),
                    ]) }}></button>
            </span>
        @endif
    </div>

    @isset($validationHint)
        <x-ui::validator-hint :attributes="$validationHint->attributes">{{ $validationHint }}</x-ui::validator-hint>
    @endisset

    <div id="{{ $errorId }}" data-input-error-message @unless ($initialError) hidden @endunless
        x-bind:hidden="!$input.errorVisible"
        {{ $part('error-message', $errorMessage ?? null)->except(['id', 'hidden', 'data-input-error-message'])->class([
            'text-sm text-error' => $belowError,
            'sr-only' => ! $belowError,
        ])->merge(['role' => 'status']) }}>
        @isset($errorMessage)
            {{ $errorMessage }}
        @else
            <span x-text="$input.validationMessage || $el.dataset.fallback" data-fallback="{{ __('Invalid value.') }}">{{ $initialError ? $initialMessage : '' }}</span>
        @endisset
    </div>

    @if ($hasDescription || $hasDescriptionEnd)
        <div class="flex flex-wrap items-start justify-between gap-x-2">
            @if ($hasDescription)
                <div id="{{ $descriptionId }}" data-input-description
                    {{ $part('description', $description)->except(['id', 'data-input-description'])->class('label') }}>{{ $description }}</div>
            @endif
            @if ($hasDescriptionEnd)
                <div id="{{ $descriptionEndId }}" data-input-description
                    {{ $part('description-end', $descriptionEnd)->except(['id', 'data-input-description'])->class('label ms-auto') }}>{{ $descriptionEnd }}</div>
            @endif
        </div>
    @endif
</div>
