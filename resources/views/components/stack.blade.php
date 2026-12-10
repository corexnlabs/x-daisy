@props(['placement' => null])

<div {{ $attributes->class(['stack', (['top' => 'stack-top', 'bottom' => 'stack-bottom', 'start' => 'stack-start', 'end' => 'stack-end'][$placement] ?? null)]) }}>{{ $slot }}</div>
