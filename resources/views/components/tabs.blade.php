<div x-as="tabs" {{ $attributes->except('class') }}>
    <div
        role="tablist"
        @if($attributes->get('orientation') === 'vertical') aria-orientation="vertical" @endif
        @class(['tabs tabs-border', $attributes->get('class')])
    >
        {{ $list ?? '' }}
    </div>
    {{ $slot }}
</div>
