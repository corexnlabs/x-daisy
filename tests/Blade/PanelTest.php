<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class PanelTest extends TestCase
{
    public function test_headerless_panel_has_local_behavior_without_a_toolbar(): void
    {
        $page = $this->renderPanel(<<<'BLADE'
            <x-ui::panel collapsed :bordered="false" :divided="false">
                <x-ui::panel.body class="gap-1" flush>Orders</x-ui::panel.body>
            </x-ui::panel>
            BLADE);
        $this->assertNotNull($page->querySelector('[x-as="panel"][collapsed][data-ui-panel="md"] > .gap-1.p-0'));
        $this->assertNull($page->querySelector('header, footer, button, .daisy-card-border, [data-divided]'));
    }

    public function test_controls_and_rich_slots_are_independent(): void
    {
        $page = $this->renderPanel(<<<'BLADE'
            <x-ui::panel size="sm" collapsible fullscreenable>
                <x-ui::panel.header description="Today">
                    <x-slot:title class="font-bold"><strong>Orders</strong></x-slot:title>
                    <x-slot:actions id="actions">Export</x-slot:actions>
                    <input type="search">
                </x-ui::panel.header>
                <x-ui::panel.body>Rows</x-ui::panel.body>
                <x-ui::panel.footer persistent>
                    <x-slot:start id="count">10</x-slot:start>
                    Page one
                    <x-slot:end id="next">Next</x-slot:end>
                </x-ui::panel.footer>
            </x-ui::panel>
            BLADE);
        $this->assertNotNull($page->querySelector('.daisy-card-border[data-divided][data-ui-panel="sm"] h2.font-bold strong'));
        $this->assertSame('Export', $page->getElementById('actions')->textContent);
        $this->assertCount(2, $page->querySelectorAll('header button[type="button"]'));
        $this->assertNotNull($page->querySelector('header > div:last-child input'));
        $this->assertFalse($page->querySelector('footer')->hasAttribute('x-bind:hidden'));
        $this->assertNotNull($page->querySelector('#count + .justify-center + #next'));
    }

    public function test_custom_controls_replace_only_the_defaults(): void
    {
        $page = $this->renderPanel(<<<'BLADE'
            <x-ui::panel collapsible fullscreenable>
                <x-ui::panel.header title="Example">
                    <x-slot:actions>Export</x-slot:actions>
                    <x-slot:controls><button>Custom</button></x-slot:controls>
                </x-ui::panel.header>
                <x-ui::panel.body>Body</x-ui::panel.body>
                <x-ui::panel.footer>Pagination</x-ui::panel.footer>
            </x-ui::panel>
            BLADE);
        $this->assertCount(1, $page->querySelectorAll('button'));
        $this->assertStringContainsString('Export', $page->querySelector('header')->textContent);
        $this->assertTrue($page->querySelector('footer')->hasAttribute('x-bind:hidden'));
        $this->assertNotNull($page->querySelector('footer > .w-full'));
    }

    public function test_nested_headers_do_not_inherit_the_outer_controls(): void
    {
        $page = $this->renderPanel(<<<'BLADE'
            <x-ui::panel collapsible fullscreenable>
                <x-ui::panel.header title="Parent" />
                <x-ui::panel.body>
                    <x-ui::panel>
                        <x-ui::panel.header title="Child" />
                        <x-ui::panel.body>Notes</x-ui::panel.body>
                    </x-ui::panel>
                </x-ui::panel.body>
            </x-ui::panel>
            BLADE);
        $this->assertCount(2, $page->querySelectorAll('button'));
    }

    private function renderPanel(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString('<!doctype html>'.Blade::render($blade), LIBXML_NOERROR);
    }
}
