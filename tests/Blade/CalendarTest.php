<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use XDaisy\Tests\TestCase;

class CalendarTest extends TestCase
{
    public function test_calendar_routes_host_and_native_attributes_and_merges_day_slot_attributes(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::calendar id="period" class="p-3" selection="range" months="2" name="dates"
                form="outside" required value="2026-08-12/2026-08-14" x-model="period"
                native:data-control="native" day:class="font-bold" day:data-priority="forwarded"
                previous:data-action="prev">
                <x-slot:day class="text-primary" data-priority="slot"><span>Day</span></x-slot:day>
                <x-ui::calendar.preset preset="today" data-preset-button="yes">Today</x-ui::calendar.preset>
            </x-ui::calendar>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);
        $host = $page->querySelector('#period.p-3[x-as="calendar"][x-model="period"]');
        $this->assertSame('range', $host->getAttribute('selection'));
        $this->assertSame('2', $host->getAttribute('months'));
        $this->assertFalse($host->hasAttribute('name'));
        $this->assertCount(1, $host->querySelectorAll('[name="dates"]'));
        $control = $host->querySelector('input[type="text"][name="dates"][required][hidden]');
        $this->assertSame('outside', $control->getAttribute('form'));
        $this->assertSame('native', $control->getAttribute('data-control'));
        $this->assertSame('2026-08-12/2026-08-14', $control->getAttribute('value'));
        $this->assertNotNull($host->querySelector('button[type="button"][data-action="prev"]'));
        $this->assertNotNull($host->querySelector('button[data-preset-button][x-as="date-preset"][preset="today"]'));
        $this->assertSame('$calendar.announcement', $host->querySelector('[data-calendar-announcement][role="status"]')->getAttribute('x-text'));
        // HTML templates keep their descendants in a separate document fragment.
        $this->assertStringContainsString('data-priority="slot"', $markup);
        $this->assertStringNotContainsString('data-priority="forwarded"', $markup);
        $this->assertMatchesRegularExpression('/class="[^"]*text-primary[^"]*font-bold/', $markup);
    }

    public function test_picker_authors_one_adaptive_panel_and_keeps_interactive_accessories_outside_trigger(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::picker.date id="depart" name="depart" mode="dialog" breakpoint="720"
                value="2026-08-12" wire:model.live="departure" size="xl" color="accent" variant="ghost" clearable
                trigger:data-trigger="custom" panel:class="border-primary" clear-action:aria-label="Clear departure"
                append:class="text-xs">
                <x-slot:label>Departure</x-slot:label>
                <x-slot:value class="font-semibold"><span data-custom-value></span></x-slot:value>
                <x-slot:append class="daisy-link"><a href="/schedule">Schedule</a></x-slot:append>
            </x-ui::picker.date>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);
        $host = $page->querySelector('#depart[x-as="date-picker"]');
        $this->assertSame('departure', $host->getAttribute('wire:model.live'));
        $this->assertNotNull($host->querySelector('[x-as="overlay"][mode="dialog"][breakpoint="720"]'));
        $this->assertCount(1, $host->querySelectorAll('dialog[anchored]'));
        $this->assertNotNull($host->querySelector('dialog#depart-panel.border-primary'));
        $announcement = $host->querySelector('#depart > [data-calendar-announcement][role="status"][aria-atomic="true"]');
        $this->assertSame('$datePicker.announcement', $announcement->getAttribute('x-text'));
        $shell = $host->querySelector('.daisy-input.daisy-input-accent.daisy-input-xl.daisy-input-ghost');
        $trigger = $shell->querySelector('button[data-trigger="custom"][aria-controls="depart-panel"]');
        $this->assertNotNull($trigger->querySelector('.font-semibold > [data-custom-value]'));
        $this->assertNull($trigger->querySelector('button, a'));
        $this->assertNotNull($shell->querySelector('.daisy-link.text-xs > a[href="/schedule"]'));
        $this->assertNotNull($shell->querySelector('button[aria-label="Clear departure"]'));
        $this->assertCount(1, $host->querySelectorAll('[name="depart"]'));
        $this->assertSame('2026-08-12', $host->querySelector('[name="depart"]')->getAttribute('value'));
    }

    public function test_exact_day_template_and_fallback_are_both_authored_with_forwarded_attributes(): void
    {
        View::addNamespace('calendar-tests', __DIR__.'/Fixtures');

        $markup = Blade::render(<<<'BLADE'
            <x-ui::calendar :day-views="['2026-12-25' => 'calendar-tests::calendar-holiday']" day:class="font-bold">
                <x-slot:day data-default-day="yes">Ordinary day</x-slot:day>
            </x-ui::calendar>
            BLADE);

        $this->assertStringContainsString('2026-12-25', $markup);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*data-exact-day="yes")(?=[^>]*class="[^"]*\bfont-bold\b)[^>]*>/', $markup);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*data-default-day="yes")(?=[^>]*class="[^"]*\bfont-bold\b)[^>]*>/', $markup);
    }

    public function test_preset_group_uses_its_forwarded_caption_in_the_single_picker_panel(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::picker.date id="report" selection="range" months="2" name="period"
                header:id="calendar-navigation" presets:class="bg-base-100" presets:data-group="reports"
                presets-label="Saved periods" presets-label:id="saved-periods" presets-label:class="font-bold">
                <x-ui::picker.date.preset preset="previous-week">Previous week</x-ui::picker.date.preset>
                <x-ui::picker.date.preset value="2026-08-01/2026-08-31" variant="outline" size="lg" color="accent"
                    class="font-medium" title="Use the August reporting period">August</x-ui::picker.date.preset>
            </x-ui::picker.date>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);
        $host = $page->querySelector('#report');
        $panel = $host->querySelector('dialog#report-panel');
        $group = $panel->querySelector('#calendar-navigation ~ div > fieldset[data-group="reports"].bg-base-100');

        $this->assertFalse($host->hasAttribute('presets-label'));
        $this->assertCount(1, $host->querySelectorAll('dialog[anchored]'));
        $this->assertCount(1, $host->querySelectorAll('[name="period"]'));
        $this->assertNotNull($group);
        $this->assertSame('saved-periods', $group->getAttribute('aria-labelledby'));
        $this->assertSame('Saved periods', $group->querySelector('#saved-periods.font-bold')->textContent);
        $this->assertCount(2, $group->querySelectorAll('button[x-as="date-preset"]'));
        $this->assertNotNull($group->querySelector('button[type="button"].daisy-btn-soft.daisy-btn-sm[preset="previous-week"]'));
        $this->assertNotNull($group->querySelector('button.daisy-btn-outline.daisy-btn-lg.daisy-btn-accent.font-medium[title="Use the August reporting period"]'));
    }

    public function test_preset_group_has_a_default_caption_and_is_omitted_without_presets(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::calendar id="locked" readonly>
                <x-ui::calendar.preset value="2026-08-12" class="daisy-btn-xs daisy-btn-ghost">August 12</x-ui::calendar.preset>
            </x-ui::calendar>
            <x-ui::calendar id="custom-day-only">
                <x-slot:day>Day</x-slot:day>
            </x-ui::calendar>
            <x-ui::picker.date id="no-presets" />
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);
        $group = $page->querySelector('#locked fieldset[aria-labelledby="locked-presets-label"]');

        $this->assertTrue($group->hasAttribute('disabled'));
        $this->assertSame('Quick dates', $group->querySelector('#locked-presets-label')->textContent);
        $this->assertNotNull($group->querySelector('button.daisy-btn-xs.daisy-btn-ghost:not(.daisy-btn-sm, .daisy-btn-soft)'));
        $this->assertNull($page->querySelector('#custom-day-only fieldset, #no-presets fieldset'));
    }

    public function test_local_datetime_draft_fields_stay_out_of_native_form_submission(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::picker.date type="datetime-local" selection="range" name="shift"
                value="2026-08-12T09:00/2026-08-12T16:00" min="2026-08-12T08:00"
                time:class="font-mono" time:name="draft-time" apply:aria-label="Apply shift" />
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);
        $host = $page->querySelector('[x-as="date-picker"][type="datetime-local"][selection="range"]');

        $this->assertCount(1, $host->querySelectorAll('input[name]'));
        $this->assertSame('2026-08-12T09:00/2026-08-12T16:00', $host->querySelector('[name="shift"]')->getAttribute('value'));
        $this->assertStringNotContainsString('name="draft-time"', $markup);
        $this->assertStringContainsString('type="date" form=""', $markup);
        $this->assertStringContainsString('type="time" step="60" form=""', $markup);
        $this->assertStringContainsString('aria-label="Apply shift"', $markup);
    }
}
