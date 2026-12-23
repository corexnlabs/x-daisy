<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class MenuTest extends TestCase
{
    public function test_menu_accepts_native_items_and_merges_list_attributes(): void
    {
        $menu = $this->renderMenu(<<<'BLADE'
            <x-ui::menu size="sm" direction="horizontal" class="daisy-rounded-box" aria-label="Settings">
                <li><a href="/profile">Profile</a></li>
            </x-ui::menu>
            BLADE)->querySelector('ul');

        $this->assertSame('Settings', $menu->getAttribute('aria-label'));
        foreach (['daisy-menu', 'daisy-menu-sm', 'daisy-menu-horizontal', 'daisy-rounded-box'] as $class) {
            $this->assertTrue($menu->classList->contains($class));
        }
        $this->assertSame('Profile', $menu->querySelector('li > a')->textContent);
    }

    public function test_active_links_and_buttons_keep_attributes_on_the_control(): void
    {
        $menu = $this->renderMenu(<<<'BLADE'
            <x-ui::menu>
                <x-ui::menu.item href="/profile" active aria-current="page">Profile</x-ui::menu.item>
                <x-ui::menu.item active item:class="row" item:data-item="save" wire:click="save" x-on:click="open = false">Save</x-ui::menu.item>
            </x-ui::menu>
            BLADE);

        $link = $menu->querySelector('li > a.daisy-menu-active');
        $this->assertSame('/profile', $link->getAttribute('href'));
        $this->assertSame('page', $link->getAttribute('aria-current'));

        $button = $menu->querySelector('li > button.daisy-menu-active');
        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertSame('save', $button->getAttribute('wire:click'));
        $this->assertSame('open = false', $button->getAttribute('x-on:click'));
        $this->assertSame('save', $menu->querySelector('li.row')->getAttribute('data-item'));
        $this->assertFalse($button->hasAttribute('data-item'));
        $this->assertStringNotContainsString('item:class=', $menu->saveHtml());
    }

    public function test_disabled_items_have_no_native_activation(): void
    {
        $menu = $this->renderMenu(<<<'BLADE'
            <x-ui::menu>
                <x-ui::menu.item href="/archived" disabled item:class="archived-row" tabindex="0">Archived</x-ui::menu.item>
                <x-ui::menu.item disabled>Save</x-ui::menu.item>
            </x-ui::menu>
            BLADE);

        $label = $menu->querySelector('li.daisy-menu-disabled.archived-row > span[role="link"]');
        $this->assertSame('true', $label->getAttribute('aria-disabled'));
        $this->assertFalse($label->hasAttribute('href'));
        $this->assertFalse($label->hasAttribute('tabindex'));
        $this->assertTrue($menu->querySelector('li.daisy-menu-disabled > button')->hasAttribute('disabled'));
    }

    public function test_heading_and_submenu_use_native_list_markup(): void
    {
        $menu = $this->renderMenu(<<<'BLADE'
            <x-ui::menu>
                <x-ui::menu.item heading item:class="group-heading" item:title="Fallback" class="heading" title="Browse">Browse</x-ui::menu.item>
                <x-ui::menu.item id="more" item:class="submenu-row" details:id="more-details" details:open x-on:click="expanded = true">
                    More
                    <x-slot:submenu class="pl-4">
                        <x-ui::menu.item href="/reports">Reports</x-ui::menu.item>
                    </x-slot:submenu>
                </x-ui::menu.item>
            </x-ui::menu>
            BLADE);

        $heading = $menu->querySelector('li.daisy-menu-title.group-heading.heading');
        $this->assertSame('Browse', trim($heading->textContent));
        $this->assertSame('Browse', $heading->getAttribute('title'));
        $details = $menu->querySelector('li.submenu-row > details#more-details');
        $this->assertTrue($details->hasAttribute('open'));
        $summary = $details->querySelector('summary#more');
        $this->assertSame('More', trim($summary->textContent));
        $this->assertSame('expanded = true', $summary->getAttribute('x-on:click'));
        $this->assertSame('/reports', $details->querySelector('ul.pl-4 > li > a')->getAttribute('href'));
        $this->assertStringNotContainsString('details:open=', $menu->saveHtml());
    }

    public function test_submenu_open_can_be_bound_to_false_and_details_attributes_require_a_submenu(): void
    {
        $menu = $this->renderMenu(<<<'BLADE'
            <x-ui::menu>
                <x-ui::menu.item :details:open="false">
                    More
                    <x-slot:submenu><x-ui::menu.item>Report</x-ui::menu.item></x-slot:submenu>
                </x-ui::menu.item>
                <x-ui::menu.item id="save" details:id="absent" details:open>Save</x-ui::menu.item>
            </x-ui::menu>
            BLADE);

        $this->assertFalse($menu->querySelector('details')->hasAttribute('open'));
        $this->assertSame('Save', $menu->querySelector('button#save')->textContent);
        $this->assertNull($menu->getElementById('absent'));
        $this->assertStringNotContainsString('details:', $menu->saveHtml());
    }

    public function test_dropdown_keeps_a_single_styled_list_for_native_and_component_items(): void
    {
        $dropdown = $this->renderMenu(<<<'BLADE'
            <x-ui::dropdown>
                <x-slot:trigger><x-ui::dropdown.trigger>Open</x-ui::dropdown.trigger></x-slot:trigger>
                <li><a href="/profile">Profile</a></li>
                <x-ui::menu.item x-on:click="$dropdown.hide()">Close</x-ui::menu.item>
            </x-ui::dropdown>
            BLADE);

        $this->assertCount(1, $dropdown->querySelectorAll('ul'));
        $list = $dropdown->querySelector('[x-as="dropdown"] > ul.daisy-dropdown-content.daisy-menu');
        $this->assertSame('/profile', $list->querySelector('li > a')->getAttribute('href'));
        $this->assertSame('$dropdown.hide()', $list->querySelector('li > button')->getAttribute('x-on:click'));
    }

    private function renderMenu(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString('<!doctype html>'.Blade::render($blade));
    }
}
