<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class DisclosureTest extends TestCase
{
    public function test_collapse_renders_native_markup_and_respects_the_initial_state(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::collapse id="arrow" open>
                <x-slot:title>Workspace</x-slot:title>
                <p>Workspace settings.</p>
            </x-ui::collapse>
            <x-ui::collapse id="plus" variant="plus" :open="false">
                <x-slot:title>Preferences</x-slot:title>
            </x-ui::collapse>
            <x-ui::collapse id="plain" variant="none">
                <x-slot:title>Profile</x-slot:title>
            </x-ui::collapse>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);

        $arrow = $page->querySelector('details#arrow.daisy-collapse.daisy-collapse-arrow[open]');
        $this->assertSame('Workspace', $arrow->querySelector('summary:first-child.daisy-collapse-title')->textContent);
        $this->assertSame('Workspace settings.', $arrow->querySelector('.daisy-collapse-content > p')->textContent);
        $this->assertFalse($arrow->hasAttribute('name'));
        $this->assertFalse($page->querySelector('details#plus.daisy-collapse.daisy-collapse-plus')->hasAttribute('open'));
        $this->assertSame('daisy-collapse', $page->querySelector('details#plain')->getAttribute('class'));
    }

    public function test_collapse_routes_attributes_and_combines_title_classes(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::collapse class="border" data-section="settings"
                title:id="fallback" title:class="text-primary" title:data-part="title"
                content:class="text-sm" content:aria-labelledby="settings-title">
                <x-slot:title id="settings-title" class="font-semibold">Settings</x-slot:title>
                <a href="/settings">View settings</a>
            </x-ui::collapse>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);

        $details = $page->querySelector('details.daisy-collapse.border[data-section="settings"]');
        $title = $details->querySelector('summary#settings-title.daisy-collapse-title.text-primary.font-semibold');
        $this->assertSame('title', $title->getAttribute('data-part'));
        $body = $details->querySelector('.daisy-collapse-content.text-sm');
        $this->assertSame('settings-title', $body->getAttribute('aria-labelledby'));
        $this->assertSame('/settings', $body->querySelector('a')->getAttribute('href'));
        $this->assertNull($page->getElementById('fallback'));
        $this->assertStringNotContainsString('title:class=', $markup);
        $this->assertStringNotContainsString('content:class=', $markup);
    }

    public function test_accordion_passes_each_group_name_to_its_items(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::accordion name="settings" id="settings" class="my-4">
                <x-ui::accordion.item open variant="plus" title:class="font-bold" content:class="text-sm">
                    <x-slot:title>Profile</x-slot:title>
                    Profile settings.
                </x-ui::accordion.item>
                <x-ui::accordion.item><x-slot:title>Notifications</x-slot:title></x-ui::accordion.item>
            </x-ui::accordion>
            <x-ui::accordion name="help" id="help">
                <x-ui::accordion.item><x-slot:title>Keyboard</x-slot:title></x-ui::accordion.item>
            </x-ui::accordion>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);

        $settings = $page->querySelector('div#settings.my-4');
        $this->assertFalse($settings->hasAttribute('name'));
        $this->assertCount(2, $settings->querySelectorAll('details[name="settings"]'));
        $this->assertCount(1, $settings->querySelectorAll('details[open]'));
        $open = $settings->querySelector('details.daisy-collapse-plus[open]');
        $this->assertSame('Profile', $open->querySelector('summary.font-bold')->textContent);
        $this->assertSame('Profile settings.', trim($open->querySelector('.daisy-collapse-content.text-sm')->textContent));
        $this->assertCount(1, $page->querySelectorAll('#help > details[name="help"]'));
        $this->assertCount(0, $page->querySelectorAll('#help > details[open]'));
    }

    public function test_accordion_requires_a_non_empty_group_name(): void
    {
        $this->expectExceptionMessage('Accordion requires a non-empty name.');

        Blade::render('<x-ui::accordion name=" "></x-ui::accordion>');
    }
}
