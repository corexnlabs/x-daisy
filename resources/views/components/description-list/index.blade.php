@props(['layout' => 'horizontal', 'bordered' => false])

@php
    $layout = $layout === 'vertical' ? 'vertical' : 'horizontal';
    $bordered = filter_var($bordered, FILTER_VALIDATE_BOOLEAN);
@endphp

<dl data-layout="{{ $layout }}" {{ $attributes->except('data-layout')->class([
    '@container/description-list grid min-w-0',
    '[&>div]:grid [&>div]:min-w-0 [&>div]:gap-x-5 [&>div]:gap-y-1',
    '[&>dt]:font-medium [&>dd]:min-w-0 [&>dd]:wrap-anywhere [&>div>dt]:font-medium [&>div>dd]:min-w-0 [&>div>dd]:wrap-anywhere',
    '[&>div]:px-4 [&>div]:py-3 daisy-rounded-box border border-base-300 bg-base-100 divide-y divide-base-300' => $bordered,
    'gap-y-4' => ! $bordered,
    '@sm/description-list:[&>div]:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] @sm/description-list:[&>div>dt]:col-start-1 @sm/description-list:[&>div>dd]:col-start-2' => $layout === 'horizontal',
]) }}>
    {{ $slot }}
</dl>
