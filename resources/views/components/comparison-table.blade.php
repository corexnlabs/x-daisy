@props([
    'tiers' => [],
    'rows' => [],
    'highlight' => null,
    'featureLabel' => null,
    'size' => null,
    'zebra' => false,
])

@php
    use Illuminate\Support\Str;
    use XDaisy\Support\Attributes;

    $part = fn (string $prefix, mixed $slot = null) => Attributes::part($attributes, $prefix, $slot);
    $table = Attributes::exceptPrefixed($attributes, 'caption', 'head', 'header', 'tier', 'body', 'row', 'feature', 'cell');
    $captionAttributes = $part('caption', $caption ?? null);
    $captionId = $captionAttributes->get('id') ?: 'comparison-caption-'.Str::uuid();
    if (! $table->has('scroll:aria-label') && ! $table->has('scroll:aria-labelledby')) {
        $table = $table->merge(['scroll:aria-labelledby' => $captionId]);
    }

    $tiers = array_values($tiers);
    $highlighted = is_int($highlight) ? $highlight : array_search($highlight, $tiers, true);
    $featureLabel ??= __('Feature');
@endphp

<x-ui::table :size="$size" :zebra="$zebra" :attributes="$table->class('w-full')">
    <caption id="{{ $captionId }}"
        {{ $captionAttributes->except('id')->class(['sr-only' => ! isset($caption), 'caption-top px-4 py-2 text-start font-semibold' => isset($caption)]) }}>
        {{ $caption ?? __('Feature comparison') }}
    </caption>
    <thead {{ $part('head')->class('bg-base-200 text-base-content') }}>
        <tr {{ $part('header') }}>
            <th scope="col" {{ $part('feature')->except('scope')->class('min-w-36 text-start whitespace-normal') }}>{{ $featureLabel }}</th>
            @foreach ($tiers as $index => $tier)
                <th scope="col" {{ $part('tier')->except('scope')->class([
                    'min-w-28 text-center whitespace-normal',
                    'bg-primary/10 font-semibold text-primary' => $index === $highlighted,
                ]) }}>{{ $tier }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody {{ $part('body') }}>
        @forelse ($rows as $row)
            @php($values = array_values($row['values'] ?? []))
            <tr {{ $part('row') }}>
                <th scope="row" {{ $part('feature')->except('scope')->class('text-start font-medium whitespace-normal') }}>{{ $row['feature'] ?? '' }}</th>
                @foreach ($tiers as $index => $tier)
                    @php($value = $values[$index] ?? null)
                    <td {{ $part('cell')->class(['text-center tabular-nums', 'bg-primary/10' => $index === $highlighted]) }}>
                        @if ($value === true)
                            <x-ui::icon name="check" class="mx-auto size-4 text-success" />
                            <span class="sr-only">{{ __('Included') }}</span>
                        @elseif ($value === false || $value === null)
                            <x-ui::icon name="minus" class="mx-auto size-4 text-base-content/60" />
                            <span class="sr-only">{{ $value === false ? __('Not included') : __('Not specified') }}</span>
                        @else
                            {{ $value }}
                        @endif
                    </td>
                @endforeach
            </tr>
        @empty
            @isset($empty)
                <tr><td colspan="{{ count($tiers) + 1 }}" {{ $empty->attributes }}>{{ $empty }}</td></tr>
            @endisset
        @endforelse
    </tbody>
</x-ui::table>
