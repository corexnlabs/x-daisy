@props(['paginator', 'size' => null])

@php
    use Illuminate\Pagination\LengthAwarePaginator;
    use Illuminate\Pagination\UrlWindow;
    use XDaisy\Support\Attributes;

    $sizeClass = ([
        'xs' => 'daisy-btn-xs',
        'sm' => 'daisy-btn-sm',
        'md' => 'daisy-btn-md',
        'lg' => 'daisy-btn-lg',
        'xl' => 'daisy-btn-xl',
    ][$size] ?? null);
    $controlClass = ['daisy-join-item daisy-btn', $sizeClass];
    $groups = $paginator instanceof LengthAwarePaginator ? array_filter(UrlWindow::make($paginator)) : [];
    $pageAttributes = Attributes::prefixed($attributes, 'page')->except(['href', 'aria-current']);
    $previousAttributes = Attributes::part($attributes, 'previous', $previous ?? null)->except('href');
    $nextAttributes = Attributes::part($attributes, 'next', $next ?? null)->except('href');
@endphp

@if ($paginator->hasPages())
    <nav {{ Attributes::exceptPrefixed($attributes, 'page', 'previous', 'next', 'group')->merge(['aria-label' => 'Pagination']) }}>
        <div {{ Attributes::prefixed($attributes, 'group')->class('daisy-join max-w-full flex-wrap') }}>
            @if ($paginator->previousPageUrl() !== null)
                <a href="{{ $paginator->previousPageUrl() }}" {{ $previousAttributes->class($controlClass)->merge(['rel' => 'prev']) }}>{{ $previous ?? __('Previous') }}</a>
            @else
                <span {{ $previousAttributes->except(['tabindex', 'role'])->class([...$controlClass, 'daisy-btn-disabled'])->merge(['aria-disabled' => 'true']) }}>{{ $previous ?? __('Previous') }}</span>
            @endif

            @foreach ($groups as $pages)
                @unless ($loop->first)
                    <span @class([...$controlClass, 'daisy-btn-disabled']) aria-hidden="true">…</span>
                @endunless
                @foreach ($pages as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span {{ $pageAttributes->except(['tabindex', 'role'])->class([...$controlClass, 'daisy-btn-active'])->merge(['aria-current' => 'page']) }}>{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" {{ $pageAttributes->class($controlClass)->merge(['aria-label' => __('Page :number', ['number' => $page])]) }}>{{ $page }}</a>
                    @endif
                @endforeach
            @endforeach

            @if ($paginator->nextPageUrl() !== null)
                <a href="{{ $paginator->nextPageUrl() }}" {{ $nextAttributes->class($controlClass)->merge(['rel' => 'next']) }}>{{ $next ?? __('Next') }}</a>
            @else
                <span {{ $nextAttributes->except(['tabindex', 'role'])->class([...$controlClass, 'daisy-btn-disabled'])->merge(['aria-disabled' => 'true']) }}>{{ $next ?? __('Next') }}</span>
            @endif
        </div>
    </nav>
@endif
