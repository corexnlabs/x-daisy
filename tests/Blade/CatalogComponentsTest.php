<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class CatalogComponentsTest extends TestCase
{
    public function test_navigation_keeps_native_controls_and_routes_attributes_to_the_right_part(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::breadcrumbs aria-label="Workspace">
                <x-ui::breadcrumbs.item current>Booking</x-ui::breadcrumbs.item>
            </x-ui::breadcrumbs>
            <x-ui::navbar end:id="forwarded" end:class="font-bold">
                <x-slot:end id="actions" class="gap-2"><button type="button">Action</button></x-slot:end>
            </x-ui::navbar>
            <x-ui::drawer id="filters" side="end" pinned="lg" panel:id="sidebar">
                <x-slot:sidebar class="border-l">Filters</x-slot:sidebar>
                <x-slot:trigger data-test="trigger">Show filters</x-slot:trigger>
                Booking content
            </x-ui::drawer>
            <x-ui::megamenu id="links">
                <x-ui::megamenu.item id="bookings">
                    <x-slot:trigger>Bookings</x-slot:trigger>
                    <p>Links</p>
                </x-ui::megamenu.item>
            </x-ui::megamenu>
            BLADE);

        $this->assertNotNull($page->querySelector('nav[aria-label="Workspace"] > ol > li > span[aria-current="page"]'));
        $this->assertNotNull($page->querySelector('#actions.daisy-navbar-end.font-bold.gap-2 > button'));
        $drawer = $page->querySelector('div.daisy-drawer.daisy-drawer-end[x-as="drawer"]');
        $this->assertNotNull($drawer->querySelector('input#filters[type="checkbox"][aria-controls="sidebar"]'));
        $this->assertNotNull($drawer->querySelector('label[for="filters"][data-test="trigger"]'));
        $this->assertNotNull($drawer->querySelector('aside#sidebar.border-l > button[data-drawer-close]'));
        $this->assertNotNull($page->querySelector('button[popovertarget="links"] + nav#links[popover]'));
        $this->assertNotNull($page->querySelector('nav#links > button[popovertarget="bookings"] + div#bookings[popover]'));
    }

    public function test_pagination_uses_the_paginator_links_and_marks_the_current_page(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            @php
                $paginator = new Illuminate\Pagination\LengthAwarePaginator([], 30, 10, 2, ['path' => '/bookings']);
                $paginator->appends(['q' => 'rooms']);
            @endphp
            <x-ui::pagination :paginator="$paginator" size="sm" previous:class="daisy-btn-outline" />
            BLADE);

        $this->assertSame('/bookings?q=rooms&page=1', $page->querySelector('a[rel="prev"].daisy-btn-sm.daisy-btn-outline')->getAttribute('href'));
        $current = $page->querySelector('span[aria-current="page"].daisy-btn-active');
        $this->assertSame('2', $current->textContent);
        $this->assertFalse($current->hasAttribute('tabindex'));
        $this->assertSame('/bookings?q=rooms&page=3', $page->querySelector('a[rel="next"]')->getAttribute('href'));
    }

    public function test_visual_and_table_markup_keep_accessible_content_and_native_control(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::table zebra pin-cols scroll:aria-label="Scrollable schedule">
                <caption>Schedule</caption>
                <tbody><tr><th scope="row">Design review</th><td>12:00</td></tr></tbody>
            </x-ui::table>
            <x-ui::diff value="35" label="Compare rooms" control:name="preview" before:class="border-primary">
                <x-slot:before class="font-bold">Before</x-slot:before>
                <x-slot:after>After</x-slot:after>
            </x-ui::diff>
            <x-ui::hover.3d zone:data-zone="tilt"><div>Room preview</div></x-ui::hover.3d>
            <x-ui::status label="Online" color="success" />
            <x-ui::mask src="/image.png" alt="Profile photo" shape="circle" />
            BLADE);

        $this->assertNotNull($page->querySelector('div[aria-label="Scrollable schedule"][tabindex="0"] > table.daisy-table-zebra.daisy-table-pin-cols'));
        $this->assertSame('Schedule', $page->querySelector('table > caption')->textContent);
        $this->assertNotNull($page->querySelector('figure.daisy-diff .daisy-diff-item-1.border-primary.font-bold'));
        $this->assertNotNull($page->querySelector('figure.daisy-diff > input[type="range"][name="preview"][value="35"][aria-label="Compare rooms"]'));
        $this->assertCount(8, $page->querySelectorAll('.daisy-hover-3d > [data-zone="tilt"][aria-hidden="true"]'));
        $this->assertNotNull($page->querySelector('span.daisy-status-success[role="img"][aria-label="Online"]'));
        $this->assertNotNull($page->querySelector('img.daisy-mask-circle[alt="Profile photo"]'));
    }

    private function renderComponent(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
