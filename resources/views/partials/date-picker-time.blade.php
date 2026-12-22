<template x-if="$datePicker.type === 'datetime-local'">
    <div {{ $part('date-time')->class('@container/editor grid min-w-0 gap-3 border-t border-base-300 pt-4') }}>
        {{-- The visible editors are drafts and have no owner form. --}}
        <template x-for="(endpoint, index) in $datePicker.draftParts" x-bind:key="index">
            <fieldset class="grid min-w-0 items-start gap-2 @min-[17rem]/editor:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]"
                x-bind:disabled="$datePicker.disabled || $datePicker.readonly">
                @if ($range)
                    <legend class="sr-only" x-text="index === 0 ? @js(__('Starts')) : @js(__('Ends'))"></legend>
                @endif
                @foreach ([
                    'date' => [__('Date'), __('Start date'), __('End date')],
                    'time' => [__('Time'), __('Start time'), __('End time')],
                ] as $field => [$singleLabel, $startLabel, $endLabel])
                    @php
                        $editor = $part($field);
                        $errorPrefix = $id.'-draft-error-'.$field.'-';
                        $reserved = ['name', 'type', 'form', 'required', 'aria-describedby'];
                        if ($field === 'time') {
                            $reserved[] = 'step';
                        }
                    @endphp
                    <div class="grid min-w-0 gap-1" x-data="{ get issue() {
                        const issue = $datePicker.draftIssue;
                        return issue?.index === index && issue.part === @js($field) ? issue : null;
                    } }">
                        <label class="grid min-w-0 gap-1 text-sm">
                            <span class="font-medium" x-text="@js($range) ? (index === 0 ? @js($startLabel) : @js($endLabel)) : @js($singleLabel)"></span>
                            <input type="{{ $field }}"@if ($field === 'time') step="60"@endif form=""
                                x-bind:data-calendar-draft="@js($field.'-') + index" x-bind:value="endpoint[@js($field)]"
                                x-on:input.stop="$datePicker.setDraftPart(index, @js($field), $event.target.value)"
                                x-bind:aria-invalid="issue ? 'true' : null"
                                x-bind:aria-describedby="[issue ? @js($errorPrefix) + index : '', @js($editor->get('aria-describedby', ''))].filter(Boolean).join(' ') || null"
                                {{ $editor->except($reserved)->class('daisy-input daisy-input-sm w-full min-w-0 px-2.5 tabular-nums aria-invalid:border-error') }} />
                        </label>
                        <p x-bind:id="@js($errorPrefix) + index" role="status" aria-atomic="true"
                            class="border-s-2 border-error ps-2 text-xs font-medium text-base-content empty:sr-only"
                            x-text="issue?.message ?? ''"
                            x-effect="if (issue) $nextTick(() => $el.scrollIntoView({ block: 'nearest', inline: 'nearest' }))"></p>
                    </div>
                @endforeach
            </fieldset>
        </template>
    </div>
</template>
