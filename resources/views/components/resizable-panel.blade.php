<div data-resizable-panel {{ $attributes->except('data-resizable-panel')->class('min-h-0 min-w-0 overflow-auto bg-base-100') }}>
    {{ $slot }}
</div>
