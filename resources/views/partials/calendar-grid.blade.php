<div data-calendar-grid tabindex="-1" x-data="{
        calendar: {{ $scope }},
        multiMonth: @js((int) $attributes->get('months', 1) > 1),
        get navigationLabel() {
            const grid = this.calendar.grid;
            return grid?.months.length === 1 ? grid.months[0].label : grid?.label;
        }
    }"
    {{ $part('content')->class('@container/calendar grid w-full min-w-0 max-w-full gap-3 data-[layout=fit]:w-(--calendar-width)') }}
    x-bind:data-layout="calendar.layout"
    x-effect="calendar.bind($el, calendar.grid?.content); if (calendar.grid?.view === 'day') multiMonth = calendar.grid.months.length > 1">
    <div {{ $part('header')->class('grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-1') }}>
        <x-ui::button variant="ghost" size="sm" shape="square" icon="chevron-left"
            x-effect="calendar.bind($el, calendar.grid?.previous)"
            :attributes="$part('previous')->class('rtl:rotate-180')->merge(['icon:class' => 'text-base'])" />
        <x-ui::button variant="ghost" size="sm"
            x-effect="calendar.bind($el, calendar.grid?.changeView)"
            :attributes="$part('view-trigger')->class('h-auto min-h-8 max-w-full min-w-0 justify-self-center px-2 py-1 text-center whitespace-normal')">
            <span class="min-w-0 wrap-anywhere" x-text="navigationLabel"></span>
            <x-ui::icon name="chevron-down" class="shrink-0 text-sm text-base-content/65" />
        </x-ui::button>
        <x-ui::button variant="ghost" size="sm" shape="square" icon="chevron-right"
            x-effect="calendar.bind($el, calendar.grid?.next)"
            :attributes="$part('next')->class('rtl:rotate-180')->merge(['icon:class' => 'text-base'])" />
    </div>

    <p class="sr-only" aria-live="polite" aria-atomic="true" x-text="navigationLabel"></p>

    @if ($range)
        <p class="daisy-rounded-field bg-primary/8 px-3 py-2 text-sm text-base-content empty:sr-only"
            role="status" aria-atomic="true" x-text="calendar.rangePending ? @js(__('Choose the end date.')) : ''"></p>
    @endif

    <div class="group/calendar-layout grid min-w-0 items-start gap-3 @min-[46rem]/calendar:data-[preset-rail]:grid-cols-[9rem_minmax(0,1fr)]"
        @if ($hasPresets) x-bind:data-preset-rail="multiMonth ? '' : null" @endif>
        @if ($hasPresets)
            @php
                $presetGroup = $part('presets');
                $presetCaption = $part('presets-label')->merge(['id' => $id.'-presets-label']);
                $presetDefaults = $presetGroup->has('aria-label') ? [] : ['aria-labelledby' => $presetCaption->get('id')];
                if (! $presetGroup->hasAny(['disabled', ':disabled'])) {
                    $presetDefaults['x-bind:disabled'] = 'calendar.disabled || calendar.readonly';
                }
            @endphp
            <fieldset
                {{ $presetGroup->except('disabled')->class('min-w-0 daisy-rounded-box border border-base-300 bg-base-200/60 p-2')->merge($presetDefaults) }}
                @disabled($flag('disabled') || $flag('readonly') || $presetGroup->has('disabled'))>
                <div class="flex flex-wrap items-center justify-between gap-2 @min-[46rem]/calendar:group-data-[preset-rail]/calendar-layout:flex-col @min-[46rem]/calendar:group-data-[preset-rail]/calendar-layout:items-stretch">
                    <div {{ $presetCaption->class('px-1 text-xs font-semibold text-base-content/75') }}>{{ $presetsLabel }}</div>
                    <div class="flex min-w-0 flex-wrap gap-1.5 @min-[46rem]/calendar:group-data-[preset-rail]/calendar-layout:flex-col @min-[46rem]/calendar:group-data-[preset-rail]/calendar-layout:[&>button]:justify-start">
                        {{ $slot }}
                    </div>
                </div>
            </fieldset>
        @endif

        <template x-if="calendar.grid?.view === 'day'">
            <div {{ $part('months')->class('flex min-w-0 flex-wrap gap-4 data-[layout=fill]:grid data-[layout=fill]:grid-cols-[repeat(auto-fit,minmax(min(100%,17.5rem),1fr))]') }}
                x-bind:data-layout="calendar.layout">
                <template x-for="month in calendar.grid.months" x-bind:key="month.key">
                    <section {{ $part('month')->class('max-w-full min-w-0') }}
                        x-bind:class="calendar.layout === 'fit' && multiMonth ? 'w-70' : 'w-full'">
                        <h3 {{ $part('month-label')->class('mb-1 text-center text-sm font-semibold') }} x-text="month.label"
                            x-bind:class="multiMonth ? '' : 'sr-only'"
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
                                            <td class="p-0" x-effect="calendar.bind($el, $day.cell)">
                                                @foreach ($dayViews as $date => $dayView)
                                                    <template x-if="$day.value === @js((string) $date)">
                                                        @include($dayView, ['dayAttributes' => $part('day')])
                                                    </template>
                                                @endforeach
                                                <template x-if="!@js(array_map('strval', array_keys($dayViews))).includes($day.value)">
                                                    <x-ui::calendar.day :attributes="$part('day', $daySlot)">{{ $daySlot ?? '' }}</x-ui::calendar.day>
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
            <table {{ $part('table')->class('w-full min-w-0 max-w-100 table-fixed border-separate border-spacing-1 justify-self-center') }}
                x-effect="calendar.bind($el, calendar.grid?.table)" x-bind:aria-label="calendar.grid.label">
                <tbody>
                    <template x-for="row in calendar.grid.options" x-bind:key="row[0].value">
                        <tr>
                            <template x-for="option in row" x-bind:key="option.value">
                                <td x-effect="calendar.bind($el, option.cell)">
                                    <template x-if="calendar.grid.view === 'month'">
                                        <x-ui::button variant="ghost" size="sm" x-effect="calendar.bind($el, option.button)"
                                            x-text="option.label"
                                            :attributes="$part('month-option')->class('w-full px-0 data-[disabled]:opacity-35 data-[selected]:daisy-btn-primary')" />
                                    </template>
                                    <template x-if="calendar.grid.view === 'year'">
                                        <x-ui::button variant="ghost" size="sm" x-effect="calendar.bind($el, option.button)"
                                            x-text="option.label"
                                            :attributes="$part('year-option')->class('w-full px-0 data-[disabled]:opacity-35 data-[selected]:daisy-btn-primary')" />
                                    </template>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </template>
    </div>
</div>
