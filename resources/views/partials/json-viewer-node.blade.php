@php
    $container = isset($node['children']);
    $close = $node['type'] === 'object' ? '}' : ']';
    $comma = $last ? '' : ',';
@endphp

@if ($container && $node['children'] !== [])
    <details @if ($depth < $depthLimit) open @endif
        class="[&[open]>summary>[data-json-closed]]:hidden">
        <summary class="w-fit cursor-pointer daisy-rounded-field px-1 hover:bg-base-300/50 focus-visible:outline-2 focus-visible:outline-primary">
            @if ($key !== null)<span class="font-medium">{{ $key }}</span><span>: </span>@endif
            <span>{{ $node['text'] }}</span><span data-json-closed>…{{ $close }}{{ $comma }}
                <span class="ms-1 text-xs text-base-content/70">{{ trans_choice(':count entry|:count entries', count($node['children'])) }}</span>
            </span>
        </summary>
        <ul class="ms-3 border-s border-base-content/15 ps-3">
            @foreach ($node['children'] as $entry)
                <li>
                    @include('x-ui::partials.json-viewer-node', ['node' => $entry['node'], 'key' => $entry['key'], 'last' => $loop->last, 'depth' => $depth + 1])
                </li>
            @endforeach
        </ul>
        <div class="px-1">{{ $close }}{{ $comma }}</div>
    </details>
@else
    <div class="px-1">
        @if ($key !== null)<span class="font-medium">{{ $key }}</span><span>: </span>@endif
        <span data-json-type="{{ $node['type'] }}" @class([
            'font-medium text-[color:color-mix(in_oklab,var(--color-base-content)_55%,var(--color-secondary))]' => $node['type'] === 'string',
            'font-medium text-[color:color-mix(in_oklab,var(--color-base-content)_55%,var(--color-primary))]' => $node['type'] === 'number',
            'font-medium text-[color:color-mix(in_oklab,var(--color-base-content)_55%,var(--color-accent))]' => in_array($node['type'], ['boolean', 'null'], true),
        ])>{{ $node['text'] }}{{ $container ? $close : '' }}</span>{{ $comma }}
    </div>
@endif
