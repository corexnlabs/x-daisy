@props(['withHandle' => false])

<div data-resizable-handle role="separator" tabindex="-1"
    x-bind:tabindex="$resizable.disabled ? -1 : 0"
    x-bind:data-orientation="$resizable.orientation"
    x-bind:aria-orientation="$resizable.orientation"
    x-bind:aria-controls="$resizable.primaryId"
    x-bind:aria-valuemin="$resizable.min"
    x-bind:aria-valuemax="$resizable.max"
    x-bind:aria-valuenow="$resizable.position"
    x-bind:aria-disabled="$resizable.disabled ? 'true' : null"
    {{ $attributes->except(['role', 'tabindex', 'data-resizable-handle', 'aria-orientation', 'aria-controls', 'aria-valuemin', 'aria-valuemax', 'aria-valuenow'])->class([
        'relative grid w-6 touch-none place-items-center bg-base-200 text-base-content/70',
        'data-[orientation=vertical]:cursor-col-resize data-[orientation=horizontal]:h-6 data-[orientation=horizontal]:w-full data-[orientation=horizontal]:cursor-row-resize aria-disabled:cursor-default',
        'hover:bg-base-300 focus-visible:z-10 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary',
    ])->merge(['aria-label' => __('Resize panels')]) }}>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif (filter_var($withHandle, FILTER_VALIDATE_BOOLEAN))
        <span aria-hidden="true" class="pointer-events-none grid place-items-center daisy-rounded-field bg-base-300 p-0.5">
            <x-ui::icon name="grip-vertical" class="size-4" x-bind:class="$resizable.orientation === 'horizontal' ? 'rotate-90' : null" />
        </span>
    @else
        <span aria-hidden="true" class="pointer-events-none rounded-full bg-current opacity-65"
            x-bind:class="$resizable.orientation === 'horizontal' ? 'h-0.5 w-4' : 'h-4 w-0.5'"></span>
    @endif
</div>
