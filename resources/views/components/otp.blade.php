@props(['length' => 6, 'size' => null, 'color' => null, 'joined' => false, 'invalid' => false, 'label' => 'One-time code'])

@php
    use XDaisy\Support\Attributes;

    $length = filter_var($length, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);
    if ($length === false) {
        throw new InvalidArgumentException('OTP length must be an integer from 1 to 8.');
    }

    $invalid = filter_var($invalid, FILTER_VALIDATE_BOOLEAN);
    $cellAttributes = Attributes::prefixed($attributes, 'cell')->except([
        'aria-hidden', 'data-otp-cell', 'data-otp-last', 'hidden', ':hidden', 'x-bind:hidden',
        ':data-otp-last', 'x-bind:data-otp-last',
    ]);
    $nativeKeys = ['id', 'name', 'form', 'value', 'required', 'disabled', 'readonly', 'autofocus', 'tabindex', 'title', 'placeholder'];
    $input = $attributes->filter(fn ($value, $name) => in_array($name, $nativeKeys, true) || str_starts_with($name, 'aria-'));
    $input = Attributes::prefixed($attributes, 'input')->merge($input->getAttributes(), escape: false);
    $host = Attributes::exceptPrefixed($attributes, 'input', 'cell', 'root')->except($nativeKeys)->whereDoesntStartWith('aria-');
    $host = Attributes::prefixed($attributes, 'root')->merge($host->getAttributes(), escape: false);
@endphp

<label x-as="otp" length="{{ $length }}" {{ $host->class([
    'otp',
    // DaisyUI sizes by span count. Use the actual length with a fixed set of cells.
    'w-[calc(var(--stride)*var(--ui-otp-length)-var(--otp-gap))]',
    "[&[length='1']]:[--ui-otp-length:1] [&[length='2']]:[--ui-otp-length:2]",
    "[&[length='3']]:[--ui-otp-length:3] [&[length='4']]:[--ui-otp-length:4]",
    "[&[length='5']]:[--ui-otp-length:5] [&[length='6']]:[--ui-otp-length:6]",
    "[&[length='7']]:[--ui-otp-length:7] [&[length='8']]:[--ui-otp-length:8]",
    '[&>[data-otp-cell][hidden]]:hidden',
    '[&.otp-joined>span[data-otp-cell][data-otp-last]]:rounded-e-[var(--radius-field)]',
    '[&.otp-joined>span[data-otp-cell][data-otp-last]]:[border-inline-end-width:var(--border)]',
    '[&.otp-joined>span[data-otp-cell][data-otp-last]:first-child]:rounded-s-[var(--radius-field)]',
    ([
        'xs' => 'otp-xs',
        'sm' => 'otp-sm',
        'md' => 'otp-md',
        'lg' => 'otp-lg',
        'xl' => 'otp-xl',
    ][$size] ?? null),
    $invalid ? 'otp-error' : ([
        'neutral' => 'otp-neutral',
        'primary' => 'otp-primary',
        'secondary' => 'otp-secondary',
        'accent' => 'otp-accent',
        'info' => 'otp-info',
        'success' => 'otp-success',
        'warning' => 'otp-warning',
        'error' => 'otp-error',
    ][$color] ?? null),
    'otp-joined' => filter_var($joined, FILTER_VALIDATE_BOOLEAN),
]) }}>
    @for ($digit = 1; $digit <= 8; $digit++)
        <span data-otp-cell aria-hidden="true" @if ($digit > $length) hidden @endif
            @if ($digit === $length) data-otp-last @endif
            x-bind:hidden="$otp.length < {{ $digit }}" x-bind:data-otp-last="$otp.length === {{ $digit }} ? '' : null"
            {{ $cellAttributes }}></span>
    @endfor
    <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $length }}" pattern="[0-9]{{ '{'.$length.'}' }}"
        {{ $input->except(['type', 'inputmode', 'autocomplete', 'maxlength', 'pattern'])->merge(array_filter([
            'aria-label' => $input->has('aria-labelledby') ? null : $label,
            'aria-invalid' => $invalid ? 'true' : null,
        ])) }}>
</label>
