@props([
    'value' => 0,
    'min' => 0,
    'max' => 100,
    'low' => null,
    'high' => null,
    'optimum' => null,
    'label' => null,
    'showValue' => true,
    'unit' => '',
    'color' => null,
])

@php
    use Illuminate\Support\Str;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Meter;
    use XDaisy\Support\Modifiers;

    $measurement = Meter::measure($value, $min, $max, $low, $high, $optimum);
    $formattedValue = $measurement['value'].$unit;
    $status = match ($measurement['status']) {
        'success' => __('Within target'),
        'warning' => __('Outside target'),
        'error' => __('Far outside target'),
        default => null,
    };
    $showValue = filter_var($showValue, FILTER_VALIDATE_BOOLEAN);
    $accessible = ['aria-label', 'aria-labelledby', 'aria-describedby', 'aria-valuetext'];
    $root = Attributes::exceptPrefixed($attributes, 'native', 'label', 'value', 'status')->except($accessible);
    $native = Attributes::prefixed($attributes, 'native')
        ->merge($attributes->only($accessible)->getAttributes(), escape: false)
        ->except(['value', 'min', 'max', 'low', 'high', 'optimum', 'role']);

    $labelAttributes = Attributes::part($attributes, 'label', $label);
    if ($label !== null && ! $native->has('aria-label') && ! $native->has('aria-labelledby')) {
        $labelId = $labelAttributes->get('id') ?: ($native->get('id') ?: $root->get('id') ?: 'meter-'.Str::uuid()).'-label';
        $labelAttributes = $labelAttributes->except('id')->merge(['id' => $labelId]);
        $native = $native->merge(['aria-labelledby' => $labelId]);
    } elseif (! $native->has('aria-label') && ! $native->has('aria-labelledby')) {
        $native = $native->merge(['aria-label' => __('Measurement')]);
    }

    $statusAttributes = Attributes::prefixed($attributes, 'status');
    if ($status !== null) {
        $statusId = $statusAttributes->get('id') ?: ($native->get('id') ?: $root->get('id') ?: 'meter-'.Str::uuid()).'-status';
        $statusAttributes = $statusAttributes->except('id')->merge(['id' => $statusId]);
        $descriptions = trim($native->get('aria-describedby', '').' '.$statusId);
        $native = $native->except('aria-describedby')->merge(['aria-describedby' => $descriptions], escape: false);
    }
@endphp

<div {{ $root->class('grid min-w-0 gap-1.5') }}>
    @if ($label !== null || $showValue)
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 text-sm">
            @if ($label !== null)
                <span {{ $labelAttributes->class('min-w-0 font-medium wrap-anywhere') }}>{{ $label }}</span>
            @endif
            @if ($showValue)
                <span aria-hidden="true" {{ Attributes::prefixed($attributes, 'value')->except('aria-hidden')
                    ->class('ms-auto text-base-content/80 tabular-nums') }}>{{ $formattedValue }}</span>
            @endif
        </div>
    @endif
    <meter
        value="{{ $measurement['value'] }}" min="{{ $measurement['min'] }}" max="{{ $measurement['max'] }}"
        @foreach (['low', 'high', 'optimum'] as $limit)
            @if ($measurement[$limit] !== null) {{ $limit }}="{{ $measurement[$limit] }}" @endif
        @endforeach
        {{ $native->merge(['aria-valuetext' => $formattedValue])->class([
            'block h-2 w-full appearance-none overflow-hidden rounded-full border-0 bg-base-300 bg-none',
            '[&::-webkit-meter-inner-element]:block [&::-webkit-meter-inner-element]:h-full',
            '[&::-webkit-meter-bar]:static [&::-webkit-meter-bar]:h-full [&::-webkit-meter-bar]:rounded-full [&::-webkit-meter-bar]:border-0 [&::-webkit-meter-bar]:bg-base-300 [&::-webkit-meter-bar]:bg-none',
            '[&::-webkit-meter-optimum-value]:rounded-full [&::-webkit-meter-optimum-value]:bg-current [&::-webkit-meter-optimum-value]:bg-none',
            '[&::-webkit-meter-suboptimum-value]:rounded-full [&::-webkit-meter-suboptimum-value]:bg-current [&::-webkit-meter-suboptimum-value]:bg-none',
            '[&::-webkit-meter-even-less-good-value]:rounded-full [&::-webkit-meter-even-less-good-value]:bg-current [&::-webkit-meter-even-less-good-value]:bg-none',
            '[&::-moz-meter-bar]:rounded-full [&::-moz-meter-bar]:bg-current [&::-moz-meter-bar]:bg-none',
            Modifiers::textColor($color ?? $measurement['status']),
        ]) }}
    >{{ $formattedValue }}</meter>
    @if ($status !== null)
        <span {{ $statusAttributes->class('text-xs text-base-content/80') }}>{{ $status }}</span>
    @endif
</div>
