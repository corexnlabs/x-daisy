@if ($hasLabel)
    <legend class="daisy-fieldset-legend me-0 w-full">
        @if ($labelSlot)
            {{ $labelSlot }}
        @elseif ($labelText !== null)
            <span {{ $labelAttributes }}>{{ $labelText }}</span>
        @endif
        @if ($labelEndSlot)
            {{ $labelEndSlot }}
        @elseif ($labelEndText !== null)
            <span {{ $labelEndAttributes }}>{{ $labelEndText }}</span>
        @endif
    </legend>
@endif
