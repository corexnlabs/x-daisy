<div data-calendar-grid x-data="{ calendar: {{ $scope }} }" tabindex="-1"
    {{ $part('content')->class('grid min-w-0 gap-3') }}
    x-bind:data-layout="calendar.layout" x-effect="calendar.bind($el, calendar.grid?.content)">
    @if ($slot->isNotEmpty())
        <div {{ $part('presets')->class('flex flex-wrap gap-2') }}>{{ $slot }}</div>
    @endif
    <div {{ $part('header')->class('flex items-center justify-between gap-2') }}>
        <x-ui::button variant="ghost" size="sm" shape="square" icon="chevron-left"
            x-effect="calendar.bind($el, calendar.grid?.previous)"
            :attributes="$part('previous')->class('rtl:rotate-180')" />
        <x-ui::button variant="ghost" size="sm"
            x-effect="calendar.bind($el, calendar.grid?.changeView)"
            :attributes="$part('view-trigger')">
            <span x-text="calendar.grid?.label"></span>
        </x-ui::button>
        <x-ui::button variant="ghost" size="sm" shape="square" icon="chevron-right"
            x-effect="calendar.bind($el, calendar.grid?.next)"
            :attributes="$part('next')->class('rtl:rotate-180')" />
    </div>

    <p class="sr-only" aria-live="polite" aria-atomic="true" x-text="calendar.grid?.label"></p>

    <template x-if="calendar.grid?.view === 'day'">
        <div {{ $part('months')->class('flex min-w-0 flex-wrap gap-4') }}>
            <template x-for="month in calendar.grid.months" x-bind:key="month.key">
                <section {{ $part('month')->class('w-70 max-w-full min-w-0') }}
                    x-bind:class="calendar.layout === 'fill' ? 'grow basis-64' : ''">
                    <h3 {{ $part('month-label')->class('mb-1 text-center text-sm font-medium') }} x-text="month.label"
                        x-bind:id="month.table.id + '-title'"></h3>
                    <table {{ $part('table')->class('w-full table-fixed border-separate border-spacing-x-0 border-spacing-y-0.5') }}
                        x-effect="calendar.bind($el, month.table)" x-bind:aria-labelledby="month.table.id + '-title'">
                        <thead>
                            <tr>
                                <template x-if="calendar.grid.showWeekNumbers">
                                    <th scope="col" aria-label="Week number" {{ $part('week-number')->class('w-6 text-center text-xs text-base-content/60') }}>#</th>
                                </template>
                                <template x-for="(weekday, index) in calendar.grid.weekdays" x-bind:key="index">
                                    <th scope="col" x-bind:aria-label="weekday.long" x-bind:title="weekday.long" x-text="weekday.narrow"
                                        {{ $part('weekday')->class('py-1 text-center text-xs font-medium text-base-content/70') }}></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="week in month.weeks" x-bind:key="week.key">
                                <tr>
                                    <template x-if="week.number !== null">
                                        <th scope="row" x-bind:aria-label="'Week ' + week.number" x-text="week.number"
                                            {{ $part('week-number')->class('text-center text-xs font-normal text-base-content/60') }}></th>
                                    </template>
                                    <template x-for="$day in week.days" x-bind:key="$day.value">
                                        <td x-effect="calendar.bind($el, $day.cell)">
                                            @foreach ($dayViews as $date => $dayView)
                                                <template x-if="$day.value === @js((string) $date)">
                                                    @include($dayView, ['dayAttributes' => $part('day')])
                                                </template>
                                            @endforeach
                                            <template x-if="!@js(array_map('strval', array_keys($dayViews))).includes($day.value)">
                                                <x-ui::calendar-day :attributes="$part('day', $daySlot)">{{ $daySlot ?? '' }}</x-ui::calendar-day>
                                            </template>
                                        </td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </section>
            </template>
        </div>
    </template>

    <template x-if="calendar.grid && calendar.grid.view !== 'day'">
        <table {{ $part('table')->class('w-full min-w-0 max-w-100 table-fixed border-separate border-spacing-1') }}
            x-effect="calendar.bind($el, calendar.grid?.table)" x-bind:aria-label="calendar.grid.label">
            <tbody>
                <template x-for="row in calendar.grid.options" x-bind:key="row[0].value">
                    <tr>
                        <template x-for="option in row" x-bind:key="option.value">
                            <td x-effect="calendar.bind($el, option.cell)">
                                <template x-if="calendar.grid.view === 'month'">
                                    <x-ui::button variant="ghost" size="sm" x-effect="calendar.bind($el, option.button)"
                                        x-text="option.label"
                                        :attributes="$part('month-option')->class('w-full px-0 data-[disabled]:opacity-35 data-[selected]:btn-primary')" />
                                </template>
                                <template x-if="calendar.grid.view === 'year'">
                                    <x-ui::button variant="ghost" size="sm" x-effect="calendar.bind($el, option.button)"
                                        x-text="option.label"
                                        :attributes="$part('year-option')->class('w-full px-0 data-[disabled]:opacity-35 data-[selected]:btn-primary')" />
                                </template>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </template>

    @if ($range)
        <p class="text-sm text-base-content/70" role="status" x-cloak x-show="calendar.rangePending">Choose the end date.</p>
    @endif
</div>
