<template x-if="$datePicker.type === 'datetime-local'">
    <div {{ $part('date-time')->class('grid gap-3 border-t border-base-300 pt-3') }}>
        {{-- The visible editors are drafts and have no owner form. --}}
        <template x-for="(endpoint, index) in $datePicker.draftParts" x-bind:key="index">
            <fieldset class="grid min-w-0 gap-2 sm:grid-cols-2" x-bind:disabled="$datePicker.disabled || $datePicker.readonly">
                @if ($range)
                    <legend class="mb-1 text-sm font-medium" x-text="index === 0 ? 'Starts' : 'Ends'"></legend>
                @endif
                <label class="grid min-w-0 gap-1 text-sm">
                    <span x-text="@js($range) ? (index === 0 ? 'Start date' : 'End date') : 'Date'"></span>
                    <input type="date" form="" x-bind:data-calendar-draft="'date-' + index" x-bind:value="endpoint.date"
                        x-on:input.stop="$datePicker.setDraftPart(index, 'date', $event.target.value)"
                        x-bind:aria-invalid="$datePicker.draftIssue?.index === index && $datePicker.draftIssue.part === 'date' ? 'true' : null"
                        x-bind:aria-describedby="$datePicker.draftIssue?.index === index && $datePicker.draftIssue.part === 'date' ? @js($id.'-draft-error') : null"
                        {{ $part('date')->except(['name', 'type', 'form', 'required'])->class('input input-sm w-full min-w-0 aria-invalid:border-error') }} />
                </label>
                <label class="grid min-w-0 gap-1 text-sm">
                    <span x-text="@js($range) ? (index === 0 ? 'Start time' : 'End time') : 'Time'"></span>
                    <input type="time" step="60" form="" x-bind:data-calendar-draft="'time-' + index" x-bind:value="endpoint.time"
                        x-on:input.stop="$datePicker.setDraftPart(index, 'time', $event.target.value)"
                        x-bind:aria-invalid="$datePicker.draftIssue?.index === index && $datePicker.draftIssue.part === 'time' ? 'true' : null"
                        x-bind:aria-describedby="$datePicker.draftIssue?.index === index && $datePicker.draftIssue.part === 'time' ? @js($id.'-draft-error') : null"
                        {{ $part('time')->except(['name', 'type', 'form', 'required', 'step'])->class('input input-sm w-full min-w-0 aria-invalid:border-error') }} />
                </label>
            </fieldset>
        </template>

        <p id="{{ $id }}-draft-error" role="status" x-show="$datePicker.draftIssue"
            x-text="$datePicker.draftIssue?.message" class="text-sm text-error"></p>
        <div class="flex flex-wrap justify-end gap-2">
            <x-ui::button size="sm" variant="outline" x-on:click="$datePicker.close()" :attributes="$part('cancel')">Cancel</x-ui::button>
            <x-ui::button size="sm" color="primary" x-on:click="$datePicker.apply()" :attributes="$part('apply')">Apply</x-ui::button>
        </div>
    </div>
</template>
