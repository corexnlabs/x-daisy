@php
    $hexAttributes = $part('hex');
    $hexDescription = trim(implode(' ', array_filter([
        $hexAttributes->get('aria-describedby'),
        $inline && $description !== null ? $descriptionId : null,
    ])));
@endphp

<div class="grid min-w-0 gap-4">
    <div {{ $part('preview', $preview ?? null)->class('flex min-w-0 items-center gap-3') }}>
        @isset($preview)
            {{ $preview }}
        @else
            <span aria-hidden="true" class="h-9 w-14 shrink-0 daisy-rounded-field border border-base-content/25"
                style="background-color: {{ $initial }}" x-bind:style="{ backgroundColor: $colorPicker.draft }"></span>
            <span class="min-w-0 font-mono text-sm" x-text="$colorPicker.draft">{{ $initial }}</span>
        @endisset
    </div>

    <div class="grid min-w-0 gap-1">
        <label for="{{ $hexId }}" {{ $part('hex-label', $hexLabel ?? null)->except('for')->class('text-sm font-medium') }}>
            {{ $hexLabel ?? __('Hex color') }}
        </label>
        <input type="text" id="{{ $hexId }}" value="{{ $initial }}" data-color-picker-hex
            x-bind:value="$colorPicker.hex" x-bind:readonly="$colorPicker.readonly"
            x-bind:disabled="$colorPicker.disabled{{ $inline ? '' : ' || !$colorPicker.open' }}"
            x-bind:aria-invalid="$colorPicker.invalid ? 'true' : null"
            x-bind:aria-describedby="[@js($hexDescription), $colorPicker.invalid ? @js($errorId) : ''].filter(Boolean).join(' ') || null"
            @disabled($isDisabled || ! $inline) @readonly($isReadonly)
            {{ $hexAttributes->except(['id', 'name', 'type', 'value', 'readonly', 'disabled', 'aria-describedby', 'data-color-picker-hex'])
                ->class([...$inputClasses, 'w-full min-w-0 font-mono aria-[invalid=true]:daisy-input-error!'])
                ->merge(['aria-describedby' => $hexDescription ?: null, 'form' => $native->get('form'), 'autocomplete' => 'off', 'spellcheck' => 'false']) }}>
        <div hidden x-bind:hidden="!$colorPicker.invalid" id="{{ $errorId }}" role="status"
            {{ $part('error-message', $errorMessage ?? null)->except(['id', 'hidden', 'role'])->class('text-sm text-base-content border-s-2 border-error ps-2') }}>
            {{ $errorMessage ?? $invalidMessage }}
        </div>
    </div>

    <div class="grid min-w-0 gap-2">
        @foreach (['hue' => __('Hue'), 'saturation' => __('Saturation'), 'lightness' => __('Lightness')] as $channel => $channelLabel)
            @php($slider = $part($channel))
            @php($sliderId = $slider->get('id') ?: $id.'-'.$channel)
            <div class="grid min-w-0 gap-1">
                <label for="{{ $sliderId }}" class="flex items-center justify-between gap-2 text-sm">
                    <span>{{ $channelLabel }}</span>
                    <span aria-hidden="true" class="font-mono tabular-nums"
                        x-text="Math.round($colorPicker.{{ $channel }}) + '{{ $channel === 'hue' ? '°' : '%' }}'"></span>
                </label>
                <input type="range" id="{{ $sliderId }}" min="0" max="{{ $channel === 'hue' ? 360 : 100 }}" step="1"
                    data-color-picker-channel="{{ $channel }}"
                    x-bind:value="$colorPicker.{{ $channel }}"
                    x-bind:disabled="$colorPicker.disabled || $colorPicker.readonly{{ $inline ? '' : ' || !$colorPicker.open' }}"
                    @disabled($isDisabled || $isReadonly || ! $inline)
                    {{ $slider->except(['type', 'name', 'id', 'min', 'max', 'step', 'value', 'disabled', 'data-color-picker-channel'])
                        ->class([
                            ...$rangeClasses, 'w-full',
                            '[--daisy-range-fill:0] [--hue-track:linear-gradient(to_right,red,yellow,lime,cyan,blue,magenta,red)] [&::-webkit-slider-runnable-track]:[background-image:var(--hue-track)] [&::-moz-range-track]:[background-image:var(--hue-track)] rtl:[--hue-track:linear-gradient(to_left,red,yellow,lime,cyan,blue,magenta,red)]' => $channel === 'hue',
                        ]) }}>
            </div>
        @endforeach
    </div>

    @if ($palette !== [])
        <fieldset {{ $part('swatches')->class('min-w-0') }}>
            <legend class="mb-2 text-sm font-medium">{{ __('Swatches') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($palette as $swatchColor => $swatchLabel)
                    <button type="button" aria-pressed="{{ $initial === $swatchColor ? 'true' : 'false' }}"
                        x-bind:aria-pressed="($colorPicker.draft === @js($swatchColor)).toString()"
                        x-bind:disabled="$colorPicker.disabled || $colorPicker.readonly{{ $inline ? '' : ' || !$colorPicker.open' }}"
                        x-on:click="$colorPicker.choose(@js($swatchColor))" @disabled($isDisabled || $isReadonly || ! $inline)
                        {{ $part('swatch')->except(['type', 'disabled', 'aria-pressed'])->class([
                            'daisy-btn daisy-btn-square daisy-btn-ghost border border-base-300 p-0.5 aria-pressed:border-base-content aria-pressed:outline aria-pressed:outline-base-content/75',
                            \XDaisy\Support\Modifiers::sizeClass('daisy-btn', $actionSize),
                        ])->merge(['aria-label' => $swatchLabel, 'title' => $swatchLabel]) }}>
                        <span aria-hidden="true" class="size-full daisy-rounded-field border border-base-content/20" style="background-color: {{ $swatchColor }}"></span>
                    </button>
                @endforeach
            </div>
        </fieldset>
    @endif
</div>
