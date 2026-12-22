<div
    class="flex w-full items-center justify-between gap-2"
    @if ($reactive)
        @unless ($hasDescription) x-show="$input.invalid" x-cloak @endunless
    @endif
>
    <div>
        @if ($reactive)
            <p class="text-error" x-show="$input.invalid" x-cloak x-text="$input.errorMessage || 'Invalid'"></p>
            @if ($descriptionSlot)
                <div x-show="!$input.invalid" {{ $descriptionAttributes->class('daisy-label') }}>
                    {{ $descriptionSlot }}
                </div>
            @elseif ($descriptionText !== null)
                <p x-show="!$input.invalid" {{ $descriptionAttributes->class('daisy-label') }}>{{ $descriptionText }}</p>
            @endif
        @else
            @if ($errorText !== null)
                <p class="text-error">{{ $errorText }}</p>
            @elseif ($descriptionSlot)
                <div {{ $descriptionAttributes->class('daisy-label') }}>{{ $descriptionSlot }}</div>
            @elseif ($descriptionText !== null)
                <p {{ $descriptionAttributes->class('daisy-label') }}>{{ $descriptionText }}</p>
            @endif
        @endif
    </div>
    @if ($descriptionEndSlot)
        <div {{ $descriptionEndAttributes->class('daisy-label') }}>{{ $descriptionEndSlot }}</div>
    @elseif ($descriptionEndText !== null)
        <p {{ $descriptionEndAttributes->class('daisy-label') }}>{{ $descriptionEndText }}</p>
    @endif
</div>
