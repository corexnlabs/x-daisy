@props(['title' => null, 'description' => null])
@aware(['collapsible' => false, 'fullscreenable' => false])

@php
    use XDaisy\Support\Attributes;

    $collapse = filter_var($collapsible, FILTER_VALIDATE_BOOLEAN);
    $maximize = filter_var($fullscreenable, FILTER_VALIDATE_BOOLEAN);
    $parts = ['start', 'title', 'description', 'actions', 'controls'];
@endphp

<header {{ Attributes::exceptPrefixed($attributes, ...$parts)->class('grid min-w-0 shrink-0 gap-2') }}>
    @if (isset($start) || isset($title) || isset($description) || isset($actions) || isset($controls) || $collapse || $maximize)
        <div class="flex flex-wrap items-center gap-2">
            @if ($collapse && !isset($controls))
                <button type="button" class="daisy-btn daisy-btn-xs daisy-btn-square daisy-btn-ghost shrink-0 text-base-content/65 hover:bg-base-200"
                    x-show="!$panel.fullscreen" x-on:click="$panel.toggleCollapse()"
                    x-bind:aria-expanded="!$panel.collapsed"
                    x-bind:aria-label="$panel.collapsed ? @js(__('Expand panel')) : @js(__('Collapse panel'))">
                    <span aria-hidden="true" class="i-tabler-chevron-down size-4 motion-safe:transition-transform motion-safe:duration-[180ms] ease-out"
                        x-bind:class="{ '-rotate-90 rtl:rotate-90': $panel.collapsed }"></span>
                </button>
            @endif
            @isset($start)
                <div {{ Attributes::part($attributes, 'start', $start)->class('shrink-0') }}>{{ $start }}</div>
            @endisset
            @if (isset($title) || isset($description))
                <div class="min-w-0 flex-[1_1_7rem] wrap-anywhere">
                    @isset($title)
                        <h2 {{ Attributes::part($attributes, 'title', $title)->class('daisy-card-title flex-wrap leading-snug [--daisy-cardtitle-fs:var(--panel-title)]') }}>{{ $title }}</h2>
                    @endisset
                    @isset($description)
                        <div {{ Attributes::part($attributes, 'description', $description)->class('text-base-content/60 leading-snug') }}>{{ $description }}</div>
                    @endisset
                </div>
            @endif
            @if (isset($actions) || isset($controls) || $maximize)
                <div class="ms-auto flex flex-wrap items-center gap-2">
                    @isset($actions)
                        <div {{ Attributes::part($attributes, 'actions', $actions)->class('daisy-card-actions') }}>{{ $actions }}</div>
                    @endisset
                    @if (isset($controls) || $maximize)
                        <div {{ Attributes::part($attributes, 'controls', $controls ?? null)->class('flex items-center gap-1') }}>
                            @isset($controls)
                                {{ $controls }}
                            @else
                                @if ($maximize)
                                    <button type="button" class="daisy-btn daisy-btn-xs"
                                        x-bind:class="$panel.fullscreen ? 'daisy-btn-primary daisy-btn-soft' : 'daisy-btn-square daisy-btn-ghost text-base-content/75'"
                                        x-on:click="$panel.toggleFullscreen()"
                                        x-bind:aria-label="$panel.fullscreen ? @js(__('Exit fullscreen')) : @js(__('Enter fullscreen'))">
                                        <span aria-hidden="true" class="size-4" x-bind:class="$panel.fullscreen ? 'i-tabler-minimize' : 'i-tabler-maximize'"></span>
                                        <span x-cloak x-show="$panel.fullscreen">{{ __('Exit fullscreen') }}</span>
                                    </button>
                                @endif
                            @endisset
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
    @if ($slot->isNotEmpty())
        <div class="min-w-0">{{ $slot }}</div>
    @endif
</header>
