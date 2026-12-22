@props(['placement' => null])

<div {{ $attributes->class(['daisy-stack', (['top' => 'daisy-stack-top', 'bottom' => 'daisy-stack-bottom', 'start' => 'daisy-stack-start', 'end' => 'daisy-stack-end'][$placement] ?? null)]) }}>{{ $slot }}</div>
