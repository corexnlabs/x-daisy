@props(['data' => null, 'label' => null, 'expandDepth' => 1, 'copyable' => true])

@php
    use Illuminate\Support\HtmlString;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\JsonDocument;

    $label ??= __('JSON');
    $document = JsonDocument::read($data);
    $depthLimit = max(0, (int) $expandDepth);
    $canCopy = $document !== null && filter_var($copyable, FILTER_VALIDATE_BOOLEAN);
    $root = Attributes::exceptPrefixed($attributes, 'header', 'viewport', 'tree', 'copy');
    $viewport = $attributes->whereStartsWith('viewport:');
@endphp

<div @if ($canCopy) x-as="clipboard" @endif {{ $root->class('min-w-0 daisy-rounded-box border border-base-300 bg-base-200/50') }}>
    <div {{ Attributes::prefixed($attributes, 'header')->class('flex flex-wrap items-center justify-between gap-2 daisy-rounded-t-box border-b border-base-300 bg-base-200 px-3 py-2') }}>
        <div class="flex min-w-0 items-center gap-2 text-sm font-medium">
            <x-ui::icon name="braces" class="size-4" />
            <span class="wrap-anywhere">{{ $label }}</span>
        </div>
        @if ($canCopy)
            <div class="flex flex-wrap items-center gap-2" x-cloak>
                <span aria-live="polite" class="min-h-5 text-sm text-base-content/80"
                    x-text="$clipboard.status === 'copied' ? @js(__('Copied')) : ($clipboard.status === 'failed' ? @js(__('Could not copy JSON')) : '')"></span>
                <x-ui::button data-clipboard-trigger icon="copy"
                    :attributes="Attributes::prefixed($attributes, 'copy')->except(['type', 'href'])->merge(['size' => 'sm', 'variant' => 'ghost'])">
                    {{ __('Copy JSON') }}
                </x-ui::button>
            </div>
        @endif
    </div>

    @if ($document === null)
        <p class="p-3 text-sm">{{ __('Unable to display this value as JSON.') }}</p>
    @else
        @if ($canCopy)
            <span hidden data-clipboard-source>{{ new HtmlString(str_replace("\r", '&#13;', e($document['source']))) }}</span>
        @endif
        <x-ui::scroll-area :label="$label" :attributes="$viewport" class="daisy-rounded-b-box">
            <div dir="ltr" {{ Attributes::prefixed($attributes, 'tree')->except('dir')->class('min-w-max p-3 font-mono text-sm leading-6 whitespace-nowrap') }}>
                @include('x-ui::partials.json-viewer-node', ['node' => $document['root'], 'key' => null, 'last' => true, 'depth' => 0])
            </div>
        </x-ui::scroll-area>
    @endif
</div>
