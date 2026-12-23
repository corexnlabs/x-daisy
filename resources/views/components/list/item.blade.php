@props(['wrap' => false])

@php use XDaisy\Support\Attributes; @endphp

<li {{ Attributes::exceptPrefixed($attributes, 'lead', 'content', 'actions')->class('daisy-list-row') }}>
    @isset($lead)
        <div {{ Attributes::part($attributes, 'lead', $lead) }}>{{ $lead }}</div>
    @endisset
    <div {{ Attributes::part($attributes, 'content', $slot)->class([
        'daisy-list-col-grow min-w-0', 'daisy-list-col-wrap' => filter_var($wrap, FILTER_VALIDATE_BOOLEAN),
    ]) }}>{{ $slot }}</div>
    @isset($actions)
        <div {{ Attributes::part($attributes, 'actions', $actions) }}>{{ $actions }}</div>
    @endisset
</li>
