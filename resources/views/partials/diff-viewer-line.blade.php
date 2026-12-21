@php
    $type = $line['type'] ?? null;
@endphp

<td @class([
    'px-2 py-1 align-top',
    'border-e border-base-content/15' => $separator,
    'bg-success/15' => $type === 'add',
    'bg-error/15' => $type === 'remove',
    'bg-base-300/30' => $line === null,
])>
    @if ($line !== null)
        <div class="grid grid-cols-[1ch_minmax(0,1fr)] items-start gap-2">
            <span aria-hidden="true" class="font-bold select-none">{{ match ($type) { 'add' => '+', 'remove' => '−', default => '' } }}</span>
            <div class="min-w-0">
                @if ($type !== 'same')<span class="sr-only">{{ $type === 'add' ? __('Added:') : __('Removed:') }} </span>@endif
                <code @class(['whitespace-pre' => ! $wrap, 'wrap-anywhere whitespace-pre-wrap' => $wrap])>{{ $line['text'] }}</code>
                @if ($type !== 'same' && ! $line['newline'])
                    <div class="text-xs text-base-content/75">{{ __('No newline at end of file') }}</div>
                @endif
            </div>
        </div>
    @endif
</td>
