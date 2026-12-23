<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class SequenceComponentsTest extends TestCase
{
    public function test_steps_marks_the_current_item_and_preserves_authored_labels_and_markers(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::steps id="booking" direction="vertical" class="w-full" aria-label="Booking progress">
                <x-ui::steps.step label="Choose a room" color="success" />
                <x-ui::steps.step id="current" current color="primary" class="custom-step" label="Fallback"
                    label:class="font-bold" label:data-part="label"
                    marker:id="fallback" marker:class="ring-2">
                    <x-slot:marker id="marker" class="bg-primary" aria-hidden="true">✓</x-slot:marker>
                    <a href="/review">Review</a>
                </x-ui::steps.step>
                <x-ui::steps.step label="<Confirm>" data-content="!" :current="false" />
            </x-ui::steps>
            <x-ui::steps id="default-steps"><x-ui::steps.step label="One" /></x-ui::steps>
            BLADE);

        $steps = $page->querySelector('ol#booking.daisy-steps.daisy-steps-vertical.w-full');
        $this->assertSame('Booking progress', $steps->getAttribute('aria-label'));
        $this->assertCount(3, $steps->querySelectorAll('li.daisy-step'));
        $this->assertSame('Choose a room', trim($steps->querySelector('li.daisy-step-success')->textContent));
        $this->assertCount(1, $steps->querySelectorAll('[aria-current="step"]'));

        $current = $steps->querySelector('li#current.daisy-step-primary.custom-step[aria-current="step"]');
        $label = $current->querySelector('span.font-bold[data-part="label"]');
        $this->assertSame('/review', $label->querySelector('a')->getAttribute('href'));
        $this->assertSame('Review', $label->textContent);
        $this->assertSame('✓', $current->querySelector('#marker.daisy-step-icon.ring-2.bg-primary[aria-hidden="true"]')->textContent);
        $this->assertFalse($current->hasAttribute('marker:id'));
        $this->assertFalse($current->hasAttribute('label:class'));
        $this->assertSame('<Confirm>', trim($steps->querySelector('li[data-content="!"]')->textContent));
        $this->assertNotNull($page->querySelector('ol#default-steps.daisy-steps-horizontal'));
    }

    public function test_timeline_renders_ordered_regions_boxes_and_slot_attribute_precedence(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::timeline id="activity" compact snap-icon class="mt-4" aria-label="Activity">
                <x-ui::timeline.item id="event" class="my-event" box="both" connector="both"
                    before:class="bg-primary" after:class="bg-secondary"
                    start:class="font-bold" start:id="forwarded"
                    middle:data-part="marker" end:class="p-3" end:id="forwarded-end">
                    <x-slot:start id="timestamp" class="text-sm"><time datetime="2027-01-11">January 11</time></x-slot:start>
                    <x-slot:middle aria-hidden="true">Done</x-slot:middle>
                    <x-slot:end id="details" class="text-primary"><a href="/booking">Booking</a></x-slot:end>
                    Ignored default
                </x-ui::timeline.item>
                <x-ui::timeline.item id="next" box="end" end:data-part="details">
                    <p>Reservation changed.</p>
                </x-ui::timeline.item>
            </x-ui::timeline>
            <x-ui::timeline direction="horizontal" id="horizontal" />
            BLADE);

        $timeline = $page->querySelector('ol#activity.daisy-timeline.daisy-timeline-vertical.daisy-timeline-compact.daisy-timeline-snap-icon.mt-4');
        $this->assertSame('Activity', $timeline->getAttribute('aria-label'));
        $item = $timeline->querySelector('li#event.my-event');
        $this->assertNotNull($item->querySelector('hr.bg-primary:first-child[aria-hidden="true"]'));
        $this->assertNotNull($item->querySelector('hr.bg-secondary:last-child[aria-hidden="true"]'));
        $this->assertSame('2027-01-11', $item->querySelector('#timestamp.daisy-timeline-start.daisy-timeline-box.font-bold.text-sm > time')->getAttribute('datetime'));
        $this->assertSame('Done', $item->querySelector('.daisy-timeline-middle[data-part="marker"][aria-hidden="true"]')->textContent);
        $this->assertSame('/booking', $item->querySelector('#details.daisy-timeline-end.daisy-timeline-box.p-3.text-primary > a')->getAttribute('href'));
        $this->assertFalse($item->hasAttribute('before:class'));
        $this->assertFalse($item->hasAttribute('start:id'));
        $this->assertStringNotContainsString('Ignored default', $item->textContent);

        $this->assertSame('Reservation changed.', $timeline->querySelector('#next > .daisy-timeline-end.daisy-timeline-box[data-part="details"] > p')->textContent);
        $this->assertNotNull($page->querySelector('ol#horizontal.daisy-timeline.daisy-timeline-horizontal'));
    }

    public function test_timeline_connector_modes_apply_per_item(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::timeline>
                @foreach (['auto', 'before', 'after', 'both', 'none'] as $mode)
                    <x-ui::timeline.item :id="$mode" :connector="$mode" before:data-line="before" after:data-line="after">
                        An event
                    </x-ui::timeline.item>
                @endforeach
            </x-ui::timeline>
            BLADE);

        foreach ([
            'auto' => ['before', 'after'],
            'before' => ['before'],
            'after' => ['after'],
            'both' => ['before', 'after'],
            'none' => [],
        ] as $mode => $expected) {
            $lines = [];

            foreach ($page->querySelectorAll("#{$mode} > hr") as $line) {
                $lines[] = $line->getAttribute('data-line');
            }

            $this->assertSame($expected, $lines, $mode);
        }
    }

    public function test_stats_support_scalar_values_and_all_named_parts(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::stats id="metrics" direction="vertical" class="w-full" aria-label="Booking metrics">
                <x-ui::stats.stat id="cancelled" class="border" heading="Cancelled" :value="0" description="This week" />
                <x-ui::stats.stat id="guest" heading="Guest" value="Value prop" description="Description prop"
                    heading:class="font-bold" value:class="text-primary" value:id="forwarded"
                    description:data-part="description" figure:data-part="figure" actions:class="my-4">
                    <x-slot:heading class="uppercase">Host</x-slot:heading>
                    <x-slot:value id="name" class="text-sm"><strong>Morgan</strong></x-slot:value>
                    <x-slot:description>On duty</x-slot:description>
                    <x-slot:figure class="size-8"><span>MR</span></x-slot:figure>
                    <x-slot:actions><button type="button" wire:click="book">Book</button></x-slot:actions>
                    Default value
                </x-ui::stats.stat>
                <x-ui::stats.stat id="default" heading="Room" value="Fallback">Garden room</x-ui::stats.stat>
            </x-ui::stats>
            <x-ui::stats id="horizontal" />
            BLADE);

        $stats = $page->querySelector('div#metrics.daisy-stats.daisy-stats-vertical.w-full');
        $this->assertSame('Booking metrics', $stats->getAttribute('aria-label'));
        $cancelled = $stats->querySelector('#cancelled.daisy-stat.border');
        $this->assertSame('Cancelled', $cancelled->querySelector('.daisy-stat-title')->textContent);
        $this->assertSame('0', $cancelled->querySelector('.daisy-stat-value')->textContent);
        $this->assertSame('This week', $cancelled->querySelector('.daisy-stat-desc')->textContent);

        $guest = $stats->querySelector('#guest.daisy-stat');
        $this->assertSame('Host', $guest->querySelector('.daisy-stat-title.font-bold.uppercase')->textContent);
        $this->assertSame('Morgan', $guest->querySelector('#name.daisy-stat-value.text-primary.text-sm > strong')->textContent);
        $this->assertSame('On duty', $guest->querySelector('.daisy-stat-desc[data-part="description"]')->textContent);
        $this->assertSame('MR', $guest->querySelector('.daisy-stat-figure.size-8[data-part="figure"] > span')->textContent);
        $this->assertSame('book', $guest->querySelector('.daisy-stat-actions.my-4 > button')->getAttribute('wire:click'));
        $this->assertFalse($guest->hasAttribute('value:id'));
        $this->assertNull($page->getElementById('forwarded'));
        $this->assertSame('Garden room', $stats->querySelector('#default > .daisy-stat-value')->textContent);
        $this->assertNotNull($page->querySelector('div#horizontal.daisy-stats.daisy-stats-horizontal'));
    }

    private function renderComponent(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString('<!doctype html>'.Blade::render($blade));
    }
}
