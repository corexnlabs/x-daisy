@if ($clearable)
    <button type="button" disabled x-bind:disabled="!$input.writable || !$input.hasValue"
        x-on:click="$input.clear({ focus: true })"
        {{ $clearAttributes->except(['type', 'disabled'])->class(['daisy-btn daisy-btn-ghost daisy-btn-xs daisy-btn-square shrink-0', $actionIconScale])->merge(['aria-label' => __('Clear')]) }}>
        @if ($clearIcon instanceof \Illuminate\View\ComponentSlot)
            <span {{ $part('clear-icon', $clearIcon)->class('inline-flex items-center') }}>{{ $clearIcon }}</span>
        @else
            <x-ui::icon :name="$clearIcon ?: 'x'" :attributes="$part('clear-icon')" />
        @endif
    </button>
@endif

@if ($inlineError)
    <span data-input-error-indicator @class(['relative inline-flex size-6 shrink-0 items-center justify-center text-error', $actionIconScale])
        @unless ($initialError) hidden @endunless x-bind:hidden="!$input.errorVisible">
        @if ($errorIcon instanceof \Illuminate\View\ComponentSlot)
            <span aria-hidden="true" {{ $part('error-icon', $errorIcon)->except('aria-hidden')->class('inline-flex items-center') }}>{{ $errorIcon }}</span>
        @else
            @php($errorIconAttributes = $part('error-icon')->class(['[:where(&)]:size-4' => $actionIconScale === null]))
            @if ($errorIcon && $errorIcon !== 'alert-circle')
                <x-ui::icon :name="$errorIcon" :attributes="$errorIconAttributes" />
            @else
                <x-ui::icon name="alert-circle" :attributes="$errorIconAttributes" />
            @endif
        @endif
        <button type="button" hidden x-bind:hidden="!$input.reportable" x-on:click="$input.showError()"
            {{ $part('error-action')->except(['type', 'hidden'])->class('absolute inset-0 cursor-pointer rounded-[inherit] focus-visible:outline-2 focus-visible:outline-offset-1')->merge([
                'aria-label' => __('Show validation error'),
            ]) }}></button>
    </span>
@endif
