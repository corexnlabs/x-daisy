@props(['name', 'label' => 'Rating', 'value' => null, 'max' => 5, 'size' => null, 'half' => false, 'clearable' => false, 'disabled' => false])

@php
    use XDaisy\Support\Attributes;

    $step = filter_var($half, FILTER_VALIDATE_BOOLEAN) ? 0.5 : 1;
    $optionAttributes = Attributes::prefixed($attributes, 'option')->except(['id', 'name', 'value', 'checked', 'type', 'disabled', 'aria-label']);
    $clearAttributes = Attributes::prefixed($attributes, 'clear')->except(['name', 'value', 'checked', 'type', 'disabled']);
    $disabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);
    $max = max(1, (int) $max);
@endphp

<div {{ Attributes::exceptPrefixed($attributes, 'option', 'clear')->class([
    'rating', ([
        'xs' => 'rating-xs',
        'sm' => 'rating-sm',
        'md' => 'rating-md',
        'lg' => 'rating-lg',
        'xl' => 'rating-xl',
    ][$size] ?? null), 'rating-half' => $step === 0.5,
])->merge(['role' => 'radiogroup', 'aria-label' => $label]) }}>
    @if (filter_var($clearable, FILTER_VALIDATE_BOOLEAN))
        <input type="radio" name="{{ $name }}" @disabled($disabled) value="" @checked($value === null || $value === '')
            {{ $clearAttributes->class('rating-hidden')->merge(['aria-label' => 'Clear rating']) }}>
    @endif
    @for ($rating = $step; $rating <= $max; $rating += $step)
        <input type="radio" name="{{ $name }}" @disabled($disabled) value="{{ $rating }}" @checked(is_numeric($value) && (float) $value === (float) $rating)
            aria-label="{{ $rating }} {{ $rating == 1 ? 'star' : 'stars' }}"
            {{ $optionAttributes->class(['mask mask-star-2', 'mask-half-1' => $step === 0.5 && fmod($rating, 1) !== 0.0, 'mask-half-2' => $step === 0.5 && fmod($rating, 1) === 0.0]) }}>
    @endfor
</div>
