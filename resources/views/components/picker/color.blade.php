@props([
    'value' => null,
    'label' => null,
    'description' => null,
    'swatches' => null,
    'mode' => 'adaptive',
    'breakpoint' => null,
    'dismiss' => null,
    'size' => null,
    'color' => null,
    'variant' => null,
    'disabled' => false,
    'readonly' => false,
])

@php
    use Illuminate\Support\Str;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Color;
    use XDaisy\Support\Modifiers;

    $mode = in_array($mode, ['adaptive', 'dropdown', 'dialog', 'inline'], true) ? $mode : 'adaptive';
    $inline = $mode === 'inline';
    $isDisabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);
    $isReadonly = filter_var($readonly, FILTER_VALIDATE_BOOLEAN);
    $initial = Color::hex($value) ?? Color::DEFAULT_HEX;
    $part = fn (string $prefix, mixed $slot = null) => Attributes::part($attributes, $prefix, $slot);
    $prefixes = [
        'label', 'description', 'native', 'trigger', 'preview', 'overlay', 'panel', 'title', 'hex', 'hex-label', 'error-message',
        'hue', 'saturation', 'lightness', 'swatches', 'swatch', 'apply', 'cancel',
    ];
    $root = Attributes::exceptPrefixed($attributes, ...$prefixes)->except(['x-as', 'data-color-picker', 'name', 'form']);
    $native = $part('native')->merge($attributes->only(['name', 'form'])->getAttributes(), escape: false);
    $id = $root->get('id') ?: 'color-picker-'.Str::uuid();
    $triggerId = $part('trigger')->get('id') ?: $id.'-trigger';
    $panelId = $part('panel')->get('id') ?: $id.'-panel';
    $labelId = $part('label', $label)->get('id') ?: $id.'-label';
    $descriptionId = $part('description', $description)->get('id') ?: $id.'-description';
    $hexId = $part('hex')->get('id') ?: $id.'-hex';
    $errorId = $part('error-message', $errorMessage ?? null)->get('id') ?: $id.'-error';
    $titleText = __('Choose a color');
    $invalidMessage = __('Enter a three- or six-digit hex color.');
    $inputClasses = Modifiers::input($color, $variant, $size);
    $rangeClasses = Modifiers::range($color, $size, false);
    $actionSize = Modifiers::compactSize($size) ?: 'sm';
    $palette = [];

    foreach (($swatches ?? [
        ['value' => '#ef4444', 'label' => __('Red')],
        ['value' => '#f97316', 'label' => __('Orange')],
        ['value' => '#eab308', 'label' => __('Yellow')],
        ['value' => '#22c55e', 'label' => __('Green')],
        ['value' => '#14b8a6', 'label' => __('Teal')],
        ['value' => '#3b82f6', 'label' => __('Blue')],
        ['value' => '#6366f1', 'label' => __('Indigo')],
        ['value' => '#a855f7', 'label' => __('Purple')],
        ['value' => '#ec4899', 'label' => __('Pink')],
        ['value' => '#111827', 'label' => __('Near black')],
    ]) as $swatch) {
        $hex = Color::hex(is_array($swatch) ? ($swatch['value'] ?? null) : $swatch);
        if ($hex !== null && ! array_key_exists($hex, $palette)) {
            $palette[$hex] = is_array($swatch) ? ($swatch['label'] ?? $hex) : $hex;
        }
    }

    $triggerDescription = trim(implode(' ', array_filter([$part('trigger')->get('aria-describedby'), $description !== null ? $descriptionId : null])));
@endphp

<div x-as="color-picker" data-color-picker data-color-value="{{ $initial }}" data-color-invalid-message="{{ $invalidMessage }}"
    @if ($inline) data-color-inline @endif
    @if ($isDisabled) disabled @endif
    @if ($isReadonly) readonly @endif
    {{ $root->class('grid min-w-0 w-full gap-2') }}>
    <input type="hidden" data-color-picker-value value="{{ $initial }}"
        @disabled($isDisabled) x-bind:disabled="$colorPicker.disabled"
        {{ $native->except(['type', 'value', 'disabled', 'readonly', 'data-color-picker-value']) }}>

    @if ($label !== null)
        @if ($inline)
            <div id="{{ $labelId }}" {{ $part('label', $label)->except('id')->class('text-sm font-medium') }}>{{ $label }}</div>
        @else
            <label id="{{ $labelId }}" for="{{ $triggerId }}"
                {{ $part('label', $label)->except(['id', 'for'])->class('text-sm font-medium') }}>{{ $label }}</label>
        @endif
    @endif

    @if ($inline)
        <div role="group" @if ($label !== null) aria-labelledby="{{ $labelId }}" @else aria-label="{{ $titleText }}" @endif
            @if ($description !== null) aria-describedby="{{ $descriptionId }}" @endif
            class="daisy-rounded-box border border-base-300 bg-base-100 p-3 sm:p-4">
            @include('x-ui::partials.color-picker-editor')
        </div>
    @else
        <div x-as="overlay" data-color-picker-overlay
            {{ $part('overlay')->except(['x-as', 'data-color-picker-overlay'])->class('min-w-0')->merge([
                'mode' => $mode, 'breakpoint' => $breakpoint, 'dismiss' => $dismiss,
            ]) }}>
            <button type="button" x-as="overlay-trigger" id="{{ $triggerId }}"
                aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $panelId }}"
                x-bind:aria-expanded="$colorPicker.open.toString()" x-bind:disabled="$colorPicker.disabled || $colorPicker.readonly"
                @disabled($isDisabled || $isReadonly)
                {{ $part('trigger')->except(['id', 'type', 'x-as', 'disabled', 'aria-haspopup', 'aria-expanded', 'aria-controls', 'aria-describedby'])
                    ->class([...$inputClasses, 'flex w-full min-w-0 items-center gap-2 text-start enabled:cursor-pointer disabled:opacity-70'])
                    ->merge(['aria-label' => $label === null ? $titleText : null, 'aria-describedby' => $triggerDescription ?: null]) }}>
                <span aria-hidden="true" class="size-[1.25em] shrink-0 daisy-rounded-field border border-base-content/25"
                    style="background-color: {{ $initial }}"
                    x-bind:style="{ backgroundColor: $colorPicker.value }"></span>
                <span class="min-w-0 grow truncate font-mono" x-text="$colorPicker.value">{{ $initial }}</span>
                <x-ui::icon name="chevron-down" class="shrink-0" />
            </button>

            <dialog x-as="overlay-panel" data-color-picker-panel anchored natural-width id="{{ $panelId }}"
                x-bind:aria-modal="$overlay.presentation === 'dialog' ? 'true' : null"
                x-bind:class="$overlay.presentation === 'dialog'
                    ? 'daisy-modal daisy-modal-bottom sm:daisy-modal-middle'
                    : 'z-50 max-h-[min(85dvh,40rem)] w-80 max-w-[calc(100vw-1rem)] overflow-hidden daisy-rounded-box border border-base-300 bg-base-100 shadow-lg open:grid open:grid-rows-[minmax(0,1fr)]'"
                {{ $part('panel')->except(['id', 'x-as', 'anchored', 'natural-width', 'data-color-picker-panel'])
                    ->merge(['aria-label' => $titleText, 'closedby' => 'any', 'wire:ignore.self' => '']) }}>
                <div class="grid min-w-0 grid-rows-[auto_minmax(0,1fr)_auto] overflow-hidden"
                    x-bind:class="$overlay.presentation === 'dialog' ? 'daisy-modal-box max-h-[90dvh] w-full p-0 sm:w-88 sm:max-w-[calc(100vw-2rem)]' : ''">
                    <header class="border-b border-base-300 px-4 py-3">
                        <h2 {{ $part('title', $title ?? null)->class('font-semibold') }}>{{ $title ?? $titleText }}</h2>
                    </header>
                    <div class="min-h-0 overflow-y-auto overscroll-contain p-4">
                        @include('x-ui::partials.color-picker-editor')
                    </div>
                    <footer class="flex flex-wrap justify-end gap-2 border-t border-base-300 bg-base-100 px-4 py-3">
                        <x-ui::button type="button" variant="ghost" x-on:click="$colorPicker.cancel()"
                            :attributes="Attributes::withDefaultSize($part('cancel', $cancel ?? null), 'daisy-btn', $actionSize)">
                            {{ $cancel ?? __('Cancel') }}
                        </x-ui::button>
                        <x-ui::button type="button" color="primary" x-on:click="$colorPicker.apply()"
                            :attributes="Attributes::withDefaultSize($part('apply', $apply ?? null), 'daisy-btn', $actionSize)">
                            {{ $apply ?? __('Apply') }}
                        </x-ui::button>
                    </footer>
                </div>
                <button type="button" class="daisy-modal-backdrop" x-show="$overlay.presentation === 'dialog'"
                    aria-label="{{ __('Dismiss color picker') }}"
                    x-on:click="$el.closest('dialog').getAttribute('closedby') === 'any' && $overlay.dismiss !== 'manual' && $colorPicker.cancel()"></button>
            </dialog>
        </div>
    @endif

    @if ($description !== null)
        <div id="{{ $descriptionId }}" {{ $part('description', $description)->except('id')->class('text-sm text-base-content/70') }}>{{ $description }}</div>
    @endif
</div>
