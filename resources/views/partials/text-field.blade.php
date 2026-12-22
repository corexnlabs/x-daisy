@php
    use Illuminate\Support\Str;
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $fieldBehavior ??= 'input';
    $isNumber = $fieldBehavior === 'number-input';
    $isTags = $fieldBehavior === 'tags-input';
    $isInput = $fieldType === 'input';
    $isTextarea = $fieldType === 'textarea';
    $isSelect = $fieldType === 'select';
    $generated = $isInput ? ($isNumber || $isTags || $slot->isEmpty()) : ! (($native ?? null) instanceof ComponentSlot);

    $part = fn (string $prefix, mixed $content = null) => Attributes::part($attributes, $prefix, $content);
    $forwarded = Attributes::exceptPrefixed(
        $attributes, 'root', 'control', 'native', 'label', 'label-end', 'description', 'description-end',
        'icon', 'icon-start', 'icon-end', 'badge', 'badge-start', 'badge-end', 'prepend', 'append',
        'clear', 'clear-action', 'clear-icon', 'error-action', 'error-icon', 'error-message',
        ...($isNumber ? ['increment', 'decrement'] : []),
        ...($isTags ? ['chip', 'remove'] : []),
    );

    if ($isInput) {
        $nativeKeys = [
            'accept', 'alt', 'autocomplete', 'autocapitalize', 'autofocus', 'capture', 'checked',
            'dirname', 'disabled', 'enterkeyhint', 'form', 'height', 'inputmode', 'list',
            'max', 'maxlength', 'min', 'minlength', 'multiple', 'name', 'pattern', 'placeholder',
            'readonly', 'required', 'spellcheck', 'src', 'step', 'tabindex', 'type', 'value', 'width',
        ];
        $nativeShorthand = $forwarded->filter(fn ($value, $name) => in_array($name, $nativeKeys, true) || str_starts_with($name, 'aria-'));
        $root = $generated ? $forwarded->except(array_keys($nativeShorthand->getAttributes())) : $forwarded;
    } else {
        [$root, $nativeShorthand] = Attributes::partition($forwarded);
    }

    $root = $part('root')->merge($root->getAttributes(), escape: false)->except(['x-as', 'data-input-feedback']);
    $forwardedNative = $part('native')->merge($nativeShorthand->getAttributes(), escape: false);
    $baseId = $root->get('id') ?: $forwardedNative->get('id') ?: $fieldType.'-'.Str::uuid();
    $labelAttributes = $part('label', $label);
    $controlId = $generated
        ? ($forwardedNative->get('id') ?: $baseId.'-native')
        : ($labelAttributes->get('for') ?: $forwardedNative->get('id') ?: $baseId.'-native');
    $descriptionId = $part('description', $description)->get('id') ?: $baseId.'-description';
    $descriptionEndId = $part('description-end', $descriptionEnd)->get('id') ?: $baseId.'-description-end';
    $errorId = $part('error-message', $errorMessage ?? null)->get('id') ?: $baseId.'-error';
    $hasContent = static fn ($value) => $value !== null && $value !== false && $value !== '';
    $hasLabel = $hasContent($label);
    $hasLabelEnd = $hasContent($labelEnd);
    $hasDescription = $hasContent($description);
    $hasDescriptionEnd = $hasContent($descriptionEnd);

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
    $hasActions = $clearable || $inlineError;
    $controlClasses = Modifiers::input($color, $variant, $size);
    $badgeSize = Modifiers::compactSize($size);
    $actionIconScale = $badgeSize !== null ? '[:where(&)]:[font-size:clamp(.75rem,1em,1.25rem)]' : null;
    $clearAttributes = Attributes::prefixed($attributes, 'clear', 'clear-action');
    $multiple = $isSelect && ! in_array($forwardedNative->get('multiple'), [false, null], true);
    $listbox = $isSelect && ($multiple || (int) $forwardedNative->get('size') > 1 || ! $generated);
    $textareaValue = '';
    if ($isTextarea) {
        $textareaValue = $forwardedNative->has('value')
            ? html_entity_decode((string) $forwardedNative->get('value'), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : (string) ($value ?? '');
    }

    $nativeAttributes = $forwardedNative->except([
        'id', 'aria-describedby', 'data-input-control', 'data-input-initial-error', 'data-input-initial-invalid',
        ...($initialAriaInvalid ? ['aria-invalid'] : []),
        ...($isInput ? [] : ['value']),
    ]);
    $nativeState = [
        'id' => $controlId,
        'data-input-control' => true,
        'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        'aria-invalid' => $initialAriaInvalid ? 'true' : null,
        'data-input-initial-invalid' => $initialAriaInvalid,
        'data-input-initial-error' => $initialErrorReference ? $errorId : null,
    ];
    $nativeAttributes = $nativeAttributes->merge($nativeState);

    if ($isNumber) {
        $hasSteppers = $nativeAttributes->get('step') !== 'any';
        $nativeAttributes = $nativeAttributes->except('type')->class([
            'tabular-nums',
            '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none' => $hasSteppers,
        ])->merge(['type' => 'number']);
    }

    if ($isTags) {
        $tagsName = $nativeAttributes->get('name');
        if ($tagsName && ! str_ends_with($tagsName, '[]')) {
            $tagsName .= '[]';
        }
        $tagsForm = $nativeAttributes->get('form');
        $tagsDisabled = $nativeAttributes->has('disabled') && $nativeAttributes->get('disabled') !== false;
        $tagsRequired = $nativeAttributes->has('required') && $nativeAttributes->get('required') !== false;
        $tagsMax = $nativeAttributes->get('max');
        $nativeAttributes = $nativeAttributes->except(['name', 'max', 'required', 'value', 'type'])
            ->class('min-w-0 flex-[1_1_6rem]')
            ->merge(['type' => 'text', 'aria-required' => $tagsRequired ? 'true' : null]);
    }
@endphp

<div x-as="{{ $isTags ? 'tags-input:$input' : $fieldBehavior }}" data-input-feedback @if ($initialError) error="{{ $errorValue }}" @endif
    @if ($isTags)
        data-tags-value="{{ json_encode(array_values((array) $value), JSON_INVALID_UTF8_SUBSTITUTE) }}"
        @if ($tagsMax !== null) data-tags-max="{{ $tagsMax }}" @endif
        @if ($tagsRequired) data-tags-required="{{ __('Enter at least one tag.') }}" @endif
    @endif
    {{ $root->class(['grid w-full min-w-0 gap-1', 'grid-cols-[minmax(0,1fr)]' => $isTags]) }}>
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
        @if ($listbox) data-input-listbox="true" @endif
        @if ($isSelect) x-bind:data-input-listbox="$input.listbox ? 'true' : null" @endif
        {{ $part('control')->except(['data-input-shell', 'data-input-invalid', 'x-bind:data-input-invalid', 'data-input-listbox', 'x-bind:data-input-listbox'])->class([
            ...$controlClasses,
            'w-full min-w-0 data-[input-invalid=true]:daisy-input-error!',
            '[&>input]:min-w-0 [&>input]:flex-1' => $isInput,
            'daisy-validator' => $validator,
        ]) }}>
        @include('x-ui::partials.text-field-accessory', [
            'region' => 'prepend',
            'accessory' => $prepend ?? null,
            'accessoryIcon' => $icon ?? $iconStart,
            'iconAttributes' => Attributes::prefixed($attributes, 'icon-start', 'icon'),
            'accessoryBadge' => $badge ?? $badgeStart,
            'badgeAttributes' => Attributes::prefixed($attributes, 'badge-start', 'badge'),
        ])

        @if ($isTags)
            <div data-input-tags>
                @include('x-ui::partials.tags-input-items')
                <input {{ $nativeAttributes }}>
            </div>
        @elseif ($isInput)
            @if ($isNumber && $hasSteppers && $steppers === 'sides')
                @include('x-ui::partials.number-input-stepper', ['action' => 'decrement'])
            @endif
            @if ($generated)
                <input {{ $nativeAttributes->merge(['type' => 'text']) }}>
            @else
                {{ $slot }}
            @endif
            @if ($isNumber && $hasSteppers && $steppers === 'sides')
                @include('x-ui::partials.number-input-stepper', ['action' => 'increment'])
            @endif
        @else
            @php
                $nativeClasses = [
                    ...Modifiers::{$fieldType}($color, $variant, $size),
                    'w-full min-w-0',
                    'daisy-validator' => $validator,
                ];
            @endphp
            @if (! $generated)
                <div @class($nativeClasses)>{{ $native }}</div>
            @elseif ($isTextarea)
                <textarea {{ $nativeAttributes->class($nativeClasses) }}>{{ "\n".$textareaValue }}</textarea>
            @else
                <select {{ $nativeAttributes->class($nativeClasses) }}>
                    @if ($hasContent($placeholder) && ! $multiple)
                        <option value="" disabled selected>{{ $placeholder }}</option>
                    @endif
                    {{ $slot }}
                </select>
            @endif
        @endif

        @include('x-ui::partials.text-field-accessory', [
            'region' => 'append',
            'accessory' => $append ?? null,
            'accessoryIcon' => $iconEnd,
            'iconAttributes' => $part('icon-end'),
            'accessoryBadge' => $badgeEnd,
            'badgeAttributes' => $part('badge-end'),
        ])

        @if ($hasActions)
            @include('x-ui::partials.text-field-actions')
        @endif
        @if ($isNumber && $hasSteppers && $steppers !== 'sides')
            <div class="daisy-join shrink-0 [--daisy-join-r:var(--input-addon-radius)]">
                @include('x-ui::partials.number-input-stepper', ['action' => 'decrement'])
                @include('x-ui::partials.number-input-stepper', ['action' => 'increment'])
            </div>
        @endif
    </div>

    @if ($isTags && $tagsMax !== null)
        <div class="text-sm text-base-content/70" role="status" hidden x-bind:hidden="!$input.atMax">
            {{ __('Tag limit reached.') }}
        </div>
    @endif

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
                    {{ $part('description', $description)->except(['id', 'data-input-description'])->class('daisy-label') }}>{{ $description }}</div>
            @endif
            @if ($hasDescriptionEnd)
                <div id="{{ $descriptionEndId }}" data-input-description
                    {{ $part('description-end', $descriptionEnd)->except(['id', 'data-input-description'])->class('daisy-label ms-auto') }}>{{ $descriptionEnd }}</div>
            @endif
        </div>
    @endif
</div>
