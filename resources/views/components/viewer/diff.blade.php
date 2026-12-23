@props(['old' => '', 'new' => '', 'mode' => 'inline', 'filename' => null, 'wrap' => false])

@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\LineDiff;

    $split = $mode === 'split';
    $wrap = filter_var($wrap, FILTER_VALIDATE_BOOLEAN);
    $lines = LineDiff::compare((string) $old, (string) $new);
    $rows = $split ? LineDiff::split($lines) : $lines;
    $label = $filename === null ? __('Text diff') : __('Diff for :filename', ['filename' => $filename]);
    $root = Attributes::exceptPrefixed($attributes, 'header', 'viewport', 'table');
    $numberClasses = 'w-10 border-e border-base-content/10 px-2 py-1 text-end align-top text-xs leading-5 text-base-content/70 tabular-nums';
@endphp

<div {{ $root->class('min-w-0 daisy-rounded-box border border-base-300 bg-base-200/50') }}>
    @if ($filename !== null)
        <div {{ Attributes::prefixed($attributes, 'header')->class('flex items-center gap-2 daisy-rounded-t-box border-b border-base-300 bg-base-200 px-3 py-2 text-sm font-medium') }}>
            <x-ui::icon name="file-diff" class="size-4" />
            <span class="min-w-0 wrap-anywhere">{{ $filename }}</span>
        </div>
    @endif
    <x-ui::scroll-area :label="$label" :attributes="$attributes->whereStartsWith('viewport:')" class="daisy-rounded-b-box">
        <table dir="ltr" {{ Attributes::prefixed($attributes, 'table')->except('dir')->class([
            'border-collapse text-start font-mono text-sm leading-5',
            'min-w-[max(100%,34rem)]' => $split,
            'min-w-full' => ! $split,
            'w-full table-fixed' => $wrap,
            'w-max' => ! $wrap,
        ]) }}>
            <caption class="sr-only">{{ $split ? __('Side-by-side diff') : __('Inline diff') }}</caption>
            <colgroup>
                <col class="w-10">
                @if ($split)<col>@endif
                <col class="w-10">
                <col>
            </colgroup>
            <thead class="sr-only">
                <tr>
                    @if ($split)
                        <th scope="col" class="w-10">{{ __('Original line number') }}</th>
                        <th scope="col">{{ __('Original text') }}</th>
                        <th scope="col" class="w-10">{{ __('Changed line number') }}</th>
                        <th scope="col">{{ __('Changed text') }}</th>
                    @else
                        <th scope="col" class="w-10">{{ __('Original line number') }}</th>
                        <th scope="col" class="w-10">{{ __('Changed line number') }}</th>
                        <th scope="col">{{ __('Line') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @if ($split)
                        @php([$left, $right] = $row)
                        <tr>
                            <td class="{{ $numberClasses }}">{{ $left['old'] ?? '' }}</td>
                            @include('x-ui::partials.diff-viewer-line', ['line' => $left, 'separator' => true])
                            <td class="{{ $numberClasses }}">{{ $right['new'] ?? '' }}</td>
                            @include('x-ui::partials.diff-viewer-line', ['line' => $right, 'separator' => false])
                        </tr>
                    @else
                        <tr>
                            <td class="{{ $numberClasses }}">{{ $row['old'] }}</td>
                            <td class="{{ $numberClasses }}">{{ $row['new'] }}</td>
                            @include('x-ui::partials.diff-viewer-line', ['line' => $row, 'separator' => false])
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="{{ $split ? 4 : 3 }}" class="p-3 text-center">{{ __('No lines to display.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui::scroll-area>
</div>
