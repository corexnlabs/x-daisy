@props(['align' => 'start', 'color' => null])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'avatar', 'header', 'bubble', 'footer')->class(['chat', $align === 'end' ? 'chat-end' : 'chat-start']) }}>
    @isset($avatar)
        <div {{ Attributes::part($attributes, 'avatar', $avatar)->class('chat-image') }}>{{ $avatar }}</div>
    @endisset
    @isset($header)
        <div {{ Attributes::part($attributes, 'header', $header)->class('chat-header') }}>{{ $header }}</div>
    @endisset
    <div {{ Attributes::part($attributes, 'bubble', $slot)->class(['chat-bubble', ([
        'neutral' => 'chat-bubble-neutral',
        'primary' => 'chat-bubble-primary',
        'secondary' => 'chat-bubble-secondary',
        'accent' => 'chat-bubble-accent',
        'info' => 'chat-bubble-info',
        'success' => 'chat-bubble-success',
        'warning' => 'chat-bubble-warning',
        'error' => 'chat-bubble-error',
    ][$color] ?? null), 'min-w-0 break-words']) }}>
        {{ $slot }}
    </div>
    @isset($footer)
        <div {{ Attributes::part($attributes, 'footer', $footer)->class('chat-footer') }}>{{ $footer }}</div>
    @endisset
</div>
