@props(['align' => 'start', 'color' => null])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'avatar', 'header', 'bubble', 'footer')->class(['daisy-chat', $align === 'end' ? 'daisy-chat-end' : 'daisy-chat-start']) }}>
    @isset($avatar)
        <div {{ Attributes::part($attributes, 'avatar', $avatar)->class('daisy-chat-image') }}>{{ $avatar }}</div>
    @endisset
    @isset($header)
        <div {{ Attributes::part($attributes, 'header', $header)->class('daisy-chat-header') }}>{{ $header }}</div>
    @endisset
    <div {{ Attributes::part($attributes, 'bubble', $slot)->class(['daisy-chat-bubble', ([
        'neutral' => 'daisy-chat-bubble-neutral',
        'primary' => 'daisy-chat-bubble-primary',
        'secondary' => 'daisy-chat-bubble-secondary',
        'accent' => 'daisy-chat-bubble-accent',
        'info' => 'daisy-chat-bubble-info',
        'success' => 'daisy-chat-bubble-success',
        'warning' => 'daisy-chat-bubble-warning',
        'error' => 'daisy-chat-bubble-error',
    ][$color] ?? null), 'min-w-0 break-words']) }}>
        {{ $slot }}
    </div>
    @isset($footer)
        <div {{ Attributes::part($attributes, 'footer', $footer)->class('daisy-chat-footer') }}>{{ $footer }}</div>
    @endisset
</div>
