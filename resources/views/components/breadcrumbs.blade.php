@php use XDaisy\Support\Attributes; @endphp

<nav {{ Attributes::exceptPrefixed($attributes, 'list')->class('breadcrumbs')->merge(['aria-label' => 'Breadcrumbs']) }}>
    <ol {{ Attributes::prefixed($attributes, 'list') }}>{{ $slot }}</ol>
</nav>
