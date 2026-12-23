<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use XDaisy\Tests\TestCase;

class ComponentSizingTest extends TestCase
{
    public static function componentSizes(): array
    {
        return [
            'extra small' => ['xs', 'xs'],
            'small' => ['sm', 'xs'],
            'medium' => ['md', 'sm'],
            'large' => ['lg', 'md'],
            'extra large' => ['xl', 'lg'],
        ];
    }

    #[DataProvider('componentSizes')]
    public function test_size_flows_to_generated_children(string $size, string $badgeSize): void
    {
        $page = $this->renderComponents(<<<'BLADE'
            <x-ui::button id="inbox" :$size icon="inbox" badge-end="3">Inbox</x-ui::button>
            <x-ui::textarea root:id="notes" :$size badge-end="Draft" />
            <x-ui::select root:id="organizer" :$size badge-end="Draft"><option>Ada</option></x-ui::select>
            <x-ui::combobox id="editors" :$size searchable multiple>
                <x-ui::combobox.option value="ada" label="Ada" />
            </x-ui::combobox>
            BLADE, ['size' => $size]);

        $this->assertNotNull($page->querySelector("#inbox.daisy-btn-{$size} .daisy-badge-{$badgeSize}"));
        $this->assertNotNull($page->querySelector("#notes .daisy-badge-{$badgeSize}"));
        $this->assertNotNull($page->querySelector("#organizer .daisy-badge-{$badgeSize}"));
        $this->assertNotNull($page->querySelector("#editors input[data-combobox-search].daisy-input-{$size}"));
        $this->assertNotNull($page->querySelector("#editors [role=listbox].daisy-menu-{$size} [role=option]"));
        $this->assertNotNull($page->querySelector("#editors [data-combobox-done].daisy-btn-{$size}"));
        $this->assertNotNull($page->querySelector("#editors .daisy-badge-ghost.daisy-badge-{$badgeSize}"));
    }

    public function test_part_overrides_and_authored_controls_keep_their_own_sizes(): void
    {
        $page = $this->renderComponents(<<<'BLADE'
            <x-ui::button id="default" badge="2">Inbox</x-ui::button>
            <x-ui::button id="compact" size="xl" badge="2" badge:size="xs" badge-end="New" badge-end:class="daisy-badge-sm">Inbox</x-ui::button>
            <x-ui::input id="custom" size="lg">
                <x-slot:prepend><x-ui::button size="xs">Preview</x-ui::button></x-slot:prepend>
            </x-ui::input>
            <x-ui::combobox id="standard" searchable multiple />
            <x-ui::combobox id="remote" size="sm" endpoint="/people" search:size="lg" menu:size="xl" badge:size="md" multiple />
            <x-ui::combobox id="authored-search" size="lg">
                <x-slot:search><input type="search" class="daisy-input daisy-input-xs" x-model="$select.query"></x-slot:search>
            </x-ui::combobox>
            BLADE);

        $this->assertSame('daisy-badge', $page->querySelector('#default .daisy-badge')->className);
        $this->assertNotNull($page->querySelector('#compact .daisy-badge-xs'));
        $this->assertSame('daisy-badge daisy-badge-sm', $page->querySelector('#compact .daisy-badge-sm')->className);
        $this->assertNotNull($page->querySelector('#custom button.daisy-btn-xs'));
        $this->assertNotNull($page->querySelector('#standard input[data-combobox-search].daisy-input-sm'));
        $this->assertSame([], array_values(array_intersect(
            iterator_to_array($page->querySelector('#standard [role=listbox]')->classList),
            ['menu-xs', 'menu-sm', 'menu-md', 'menu-lg', 'menu-xl'],
        )));
        $this->assertNotNull($page->querySelector('#standard .daisy-badge-ghost.daisy-badge-sm'));
        $this->assertNotNull($page->querySelector('#remote input[data-combobox-search].daisy-input-lg'));
        $this->assertNotNull($page->querySelector('#remote [role=listbox].daisy-menu-xl template'));
        $this->assertNotNull($page->querySelector('#remote .daisy-badge-ghost.daisy-badge-md'));
        $this->assertNotNull($page->querySelector('#authored-search input[type=search].daisy-input-xs'));
        $this->assertNull($page->querySelector('#authored-search [data-combobox-search]'));
    }

    public function test_surfaces_size_their_own_triggers_and_menus(): void
    {
        $page = $this->renderComponents(<<<'BLADE'
            <x-ui::dropdown id="outer" size="lg" menu:size="xl">
                <x-slot:trigger><x-ui::dropdown.trigger size="sm">Open</x-ui::dropdown.trigger></x-slot:trigger>
                <li>
                    <x-ui::dropdown id="inner" size="sm">
                        <x-slot:trigger><x-ui::dropdown.trigger>More</x-ui::dropdown.trigger></x-slot:trigger>
                        <li><button type="button">Action</button></li>
                    </x-ui::dropdown>
                </li>
            </x-ui::dropdown>
            <x-ui::overlay id="adaptive" size="sm" menu:aria-label="Filters">
                <x-slot:trigger><x-ui::overlay.trigger>Open filters</x-ui::overlay.trigger></x-slot:trigger>
                <li>Filters</li>
            </x-ui::overlay>
            <x-ui::dialog.trigger size="xl">Confirm</x-ui::dialog.trigger>
            <x-ui::megamenu id="default-nav" size="sm">Navigation</x-ui::megamenu>
            <x-ui::megamenu id="help-nav" size="sm" toggle:size="lg">
                <x-slot:toggle size="md">Help</x-slot:toggle>
            </x-ui::megamenu>
            BLADE);

        $this->assertStringContainsString('[:where(&)>:where([data-ui-surface-trigger])]:daisy-btn-lg', $page->getElementById('outer')->className);
        $this->assertNotNull($page->querySelector('#outer > [data-ui-surface-trigger].daisy-btn-sm'));
        $this->assertNotNull($page->querySelector('#outer > .daisy-menu-xl'));
        $this->assertStringContainsString('[:where(&)>:where([data-ui-surface-trigger])]:daisy-btn-sm', $page->getElementById('inner')->className);
        $this->assertStringContainsString('[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-sm', $page->querySelector('#inner > .daisy-menu-sm')->className);
        $this->assertNotNull($page->querySelector('#adaptive > .daisy-menu-sm[aria-label=Filters][x-show]'));
        $this->assertNotNull($page->querySelector('#adaptive > dialog .daisy-modal-box'));
        $this->assertNotNull($page->querySelector('[x-as=dialog-trigger].daisy-btn-xl'));
        $this->assertNotNull($page->querySelector('[popovertarget=default-nav].daisy-btn-sm'));
        $this->assertNotNull($page->querySelector('[popovertarget=help-nav].daisy-btn-md'));
    }

    private function renderComponents(string $blade, array $data = []): HTMLDocument
    {
        return HTMLDocument::createFromString('<!doctype html>'.Blade::render($blade, $data), LIBXML_NOERROR);
    }
}
