@php
    use Illuminate\Support\Str;
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $id = $attributes->get('id') ?: 'calendar-'.Str::uuid();
    $scope = $isPicker ? '$datePicker' : '$calendar';
    $labelSlot = ($label ?? null) instanceof ComponentSlot ? $label : null;
    $labelText = $attributes->get('label');
    $descriptionSlot = ($description ?? null) instanceof ComponentSlot ? $description : null;
    $descriptionText = $attributes->get('description');
    $hasDescription = $descriptionSlot || $descriptionText;
    $valueSlot = ($value ?? null) instanceof ComponentSlot ? $value : null;
    $daySlot = ($day ?? null) instanceof ComponentSlot ? $day : null;
    $hasPresets = $slot->hasActualContent();
    $presetsLabel = $attributes->get('presets-label') ?: __('Quick dates');
    $calendarWidth = $hasPresets
        ? '[&[months="2"]]:[--calendar-width:48rem] [&[months="3"]]:[--calendar-width:67rem]'
        : '[&[months="2"]]:[--calendar-width:37rem] [&[months="3"]]:[--calendar-width:56rem]';
    $range = $attributes->get('selection') === 'range';
    $withTime = $isPicker && $attributes->get('type') === 'datetime-local';
    $placeholder = $attributes->get('placeholder', $withTime
        ? ($range ? 'Choose dates and times' : 'Choose a date and time')
        : ($range ? 'Choose dates' : 'Choose a date'));
    $flag = fn ($key) => filter_var($attributes->get($key), FILTER_VALIDATE_BOOLEAN);
    $pickerOptions = ['mode', 'breakpoint', 'dismiss'];
    $presentationAttributes = $attributes->only($pickerOptions);
    $rootOnly = ['id', 'label', 'description', 'placeholder', 'size', 'variant', 'color', 'icon', 'icon-end', 'clearable', 'day-views', 'closedby', 'presets-label'];
    $prefixes = [
        'label', 'description', 'error', 'native', 'trigger-shell', 'trigger', 'value', 'placeholder',
        'prepend', 'append', 'trigger-icon', 'clear-action', 'clear-icon', 'overlay', 'panel', 'dialog-header',
        'dialog-title', 'dialog-close', 'presets', 'presets-label', 'content', 'header', 'previous', 'next', 'view-trigger',
        'months', 'month', 'month-label', 'table', 'weekday', 'week-number', 'day', 'month-option', 'year-option', 'date-time', 'date', 'time', 'cancel', 'apply',
    ];
    $part = function (string $prefix, ?ComponentSlot $namedSlot = null) use ($attributes) {
        $forwarded = Attributes::prefixed($attributes, $prefix);
        return $namedSlot ? $namedSlot->attributes->merge($forwarded->getAttributes(), escape: false) : $forwarded;
    };
    $fieldAttributes = Attributes::exceptPrefixed($attributes, ...$prefixes);
    $formKeys = ['name', 'form', 'autocomplete'];
    $native = $part('native')->merge($fieldAttributes->only($formKeys)->getAttributes(), escape: false)
        ->except(['type', 'id', 'value', 'disabled', 'readonly', 'required', 'hidden', 'tabindex', 'aria-hidden', 'data-calendar-control']);
    $fieldAttributes = $fieldAttributes->except(array_merge($rootOnly, $formKeys, $pickerOptions, ['x-as']));
    $size = $attributes->get('size');
    $triggerClasses = Modifiers::input($attributes->get('color'), $attributes->get('variant'), $size);
    if ($attributes->get('error')) {
        $triggerClasses = Modifiers::input('error', $attributes->get('variant'), $size);
    }
    $triggerIcon = $attributes->get('icon-end', 'calendar');
    $icon = $attributes->get('icon');
    $clearable = $flag('clearable');
    $prependSlot = ($prepend ?? null) instanceof ComponentSlot ? $prepend : null;
    $appendSlot = ($append ?? null) instanceof ComponentSlot ? $append : null;
    $title = $labelText ?: $placeholder;
    $dayViews = $attributes->get('day-views', []);
    $dayViews = is_array($dayViews) ? $dayViews : [];
@endphp

<div id="{{ $id }}" x-as="{{ $isPicker ? 'date-picker' : 'calendar' }}"
    {{ $fieldAttributes->class([
        'min-w-0 max-w-full grid-cols-1 gap-2 [--calendar-width:18rem]',
        $calendarWidth,
        'grid' => $isPicker,
        'inline-grid has-[>[data-calendar-grid][data-layout=fill]]:w-full' => ! $isPicker,
    ]) }}>
    @if ($labelSlot || $labelText)
        @if ($isPicker)
            <label for="{{ $id }}-trigger" {{ $part('label', $labelSlot)->class('text-sm font-medium') }}>{{ $labelSlot ?? $labelText }}</label>
        @else
            <div {{ $part('label', $labelSlot)->class('text-sm font-medium') }}>{{ $labelSlot ?? $labelText }}</div>
        @endif
    @endif

    @if ($isPicker)
        <div x-as="overlay" data-date-picker-overlay
            x-on:input.stop x-on:change.stop
            {{ $part('overlay')->except(['x-as', 'data-date-picker-overlay'])->merge($presentationAttributes->getAttributes(), escape: false)->class('min-w-0') }}>
            <div {{ $part('trigger-shell')->class([...$triggerClasses, 'flex w-full min-w-0 items-center gap-2 focus-within:outline-2']) }}
                x-bind:class="{ 'daisy-input-error!': $datePicker.invalid }">
                @if ($prependSlot || $icon)
                    <span data-date-picker-accessory {{ $part('prepend', $prependSlot)->class('inline-flex shrink-0 items-center') }}>
                        @if ($prependSlot)
                            {{ $prependSlot }}
                        @else
                            <x-ui::icon :name="$icon" />
                        @endif
                    </span>
                @endif
                <button x-as="overlay-trigger" id="{{ $id }}-trigger" type="button" data-date-picker-trigger
                    aria-controls="{{ $id }}-panel" aria-haspopup="dialog" aria-expanded="false"
                    x-bind:aria-expanded="$datePicker.open.toString()" x-bind:disabled="$datePicker.disabled || $datePicker.readonly"
                    x-bind:aria-invalid="$datePicker.invalid ? 'true' : null"
                    x-bind:aria-describedby="[$datePicker.invalid ? @js($id.'-error') : '', @js($hasDescription ? $id.'-description' : ''), @js($part('trigger')->get('aria-describedby', ''))].filter(Boolean).join(' ') || null"
                    @disabled($flag('disabled') || $flag('readonly'))
                    {{ $part('trigger')->except(['id', 'type', 'x-as', 'disabled', 'aria-controls', 'aria-expanded', 'aria-describedby'])->class('flex h-full min-w-0 grow items-center gap-2 text-start enabled:cursor-pointer focus:outline-none') }}>
                    <span x-show="!$datePicker.value" {{ $part('placeholder')->class('min-w-0 grow truncate text-base-content/60') }}>{{ $placeholder }}</span>
                    <span x-show="$datePicker.value" x-cloak {{ $part('value', $valueSlot)->class('min-w-0 grow truncate') }}>
                        @if ($valueSlot)
                            {{ $valueSlot }}
                        @else
                            <span x-text="$datePicker.displayValue"></span>
                        @endif
                    </span>
                    @unless ($appendSlot)
                        <x-ui::icon :name="$triggerIcon" :attributes="$part('trigger-icon')->class('shrink-0')" />
                    @endunless
                </button>
                @if ($appendSlot)
                    <span data-date-picker-accessory {{ $part('append', $appendSlot)->class('inline-flex shrink-0 items-center') }}>{{ $appendSlot }}</span>
                @endif
                @if ($clearable)
                    <x-ui::button data-calendar-clear size="xs" variant="ghost" shape="square"
                        x-cloak x-show="$datePicker.value && !$datePicker.readonly && !$datePicker.disabled"
                        x-on:click="$datePicker.clear()" :attributes="$part('clear-action')->class([
                            '[:where(&)]:[font-size:clamp(.75rem,1em,1.25rem)]' => filled($size),
                        ])->merge(['aria-label' => 'Clear date'])">
                        <x-ui::icon name="x" :attributes="$part('clear-icon')" />
                    </x-ui::button>
                @endif
            </div>

            <dialog x-as="overlay-panel" anchored natural-width id="{{ $id }}-panel"
                aria-labelledby="{{ $id }}-title" x-bind:aria-modal="$overlay.presentation === 'dialog' ? 'true' : null"
                x-bind:class="$overlay.presentation === 'dialog'
                    ? 'daisy-modal daisy-modal-bottom sm:daisy-modal-middle'
                    : 'z-50 max-h-[min(85dvh,40rem)] w-[calc(var(--calendar-width)+2rem)] max-w-[calc(100vw-1rem)] overflow-hidden daisy-rounded-box border border-base-300 bg-base-100 shadow-lg open:grid open:grid-rows-[minmax(0,1fr)]'"
                {{ $part('panel')->except(['id', 'x-as', 'aria-labelledby', 'anchored', 'natural-width'])->merge(['closedby' => $attributes->get('closedby', 'any'), 'wire:ignore.self' => '']) }}>
                <div class="grid min-w-0 grid-rows-[auto_minmax(0,1fr)_auto] overflow-hidden"
                    x-bind:class="$overlay.presentation === 'dialog'
                        ? 'daisy-modal-box max-h-[90dvh] w-full p-0 sm:w-[calc(var(--calendar-width)+2rem)] sm:max-w-[calc(100vw-2rem)]'
                        : ''">
                    <header {{ $part('dialog-header')->class('flex min-w-0 items-center justify-between gap-3 border-b border-base-300 px-4 py-2') }}>
                        <h2 id="{{ $id }}-title" {{ $part('dialog-title')->except('id')->class('font-semibold') }}>{{ $title }}</h2>
                        <x-ui::button size="sm" shape="square" variant="ghost" icon="x" x-on:click="$datePicker.close()"
                            :attributes="$part('dialog-close')->merge(['aria-label' => 'Close date picker'])" />
                    </header>
                    <div class="grid min-w-0 grid-cols-1 content-start items-start gap-4 overflow-y-auto overscroll-contain p-4"
                        x-effect="if ($datePicker.open) $el.scrollTop = 0"
                        x-on:focusin="if ($event.target.matches('[data-part=table-cell-trigger]')) $event.target.scrollIntoView({ block: 'nearest', inline: 'nearest' })">
                        @include('x-ui::partials.calendar-grid')
                        @include('x-ui::partials.date-picker-time')
                    </div>
                    <template x-if="$datePicker.type === 'datetime-local'">
                        <footer class="flex flex-wrap justify-end gap-2 border-t border-base-300 bg-base-100 px-4 py-3 pb-[max(.75rem,env(safe-area-inset-bottom))]">
                            <x-ui::button size="sm" variant="ghost" x-on:click="$datePicker.close()" :attributes="$part('cancel')">{{ __('Cancel') }}</x-ui::button>
                            <x-ui::button size="sm" color="primary" x-on:click="$datePicker.apply()" :attributes="$part('apply')">{{ __('Apply') }}</x-ui::button>
                        </footer>
                    </template>
                </div>
            </dialog>
        </div>
    @else
        @include('x-ui::partials.calendar-grid')
    @endif

    @if ($hasDescription)
        <div id="{{ $id }}-description" {{ $part('description', $descriptionSlot)->except('id')->class('text-sm text-base-content/70') }}>{{ $descriptionSlot ?? $descriptionText }}</div>
    @endif
    <p id="{{ $id }}-error" role="status" x-cloak x-show="{{ $scope }}.invalid" x-text="{{ $scope }}.validationMessage"
        {{ $part('error')->except('id')->class('text-sm text-error') }}></p>
    <p data-calendar-announcement role="status" aria-atomic="true" class="sr-only" x-text="{{ $scope }}.announcement"></p>

    <input type="text" data-calendar-control hidden tabindex="-1" aria-hidden="true"
        value="{{ $attributes->get('value', '') }}" @required($flag('required')) @disabled($flag('disabled')) @readonly($flag('readonly'))
        {{ $native }} />
</div>
