<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class TooltipTest extends TestCase
{
    public function test_tooltip_renders_escaped_text_and_preserves_trigger_attributes(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::tooltip :text="$tip" id="copy" class="inline-flex">
                <x-ui::button data-tooltip-trigger icon="copy" aria-label="Copy link" wire:click="copy" />
            </x-ui::tooltip>
            BLADE, ['tip' => '<strong>Copies the link</strong>']);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);

        $tooltip = $page->querySelector('#copy.daisy-tooltip.daisy-tooltip-top.inline-flex[data-ui-tooltip][x-as="tooltip"]');
        $content = $tooltip->querySelector('span.daisy-tooltip-content[role="tooltip"][hidden][data-tooltip-content]');
        $this->assertSame('<strong>Copies the link</strong>', trim($content->textContent));
        $this->assertNull($content->querySelector('strong'));
        $trigger = $tooltip->querySelector('button[data-tooltip-trigger]');
        $this->assertSame('Copy link', $trigger->getAttribute('aria-label'));
        $this->assertSame('copy', $trigger->getAttribute('wire:click'));
    }

    public function test_content_slot_wins_and_merges_forwarded_classes(): void
    {
        $markup = Blade::render(<<<'BLADE'
            <x-ui::tooltip text="Fallback" placement="left" content:class="font-mono" content:id="fallback"
                content:data-extra="preserved" content:role="dialog" :content:hidden="false">
                <x-slot:content class="font-semibold" id="shortcut"><kbd>Ctrl</kbd> + <kbd>K</kbd></x-slot:content>
                <button type="button" data-tooltip-trigger>Shortcut</button>
            </x-ui::tooltip>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$markup);

        $tooltip = $page->querySelector('.daisy-tooltip-left');
        $content = $tooltip->querySelector('#shortcut.daisy-tooltip-content.font-mono.font-semibold');
        $this->assertCount(2, $content->querySelectorAll('kbd'));
        $this->assertSame('preserved', $content->getAttribute('data-extra'));
        $this->assertSame('tooltip', $content->getAttribute('role'));
        $this->assertTrue($content->hasAttribute('hidden'));
        $this->assertStringNotContainsString('Fallback', $tooltip->textContent);
        $this->assertNull($page->getElementById('fallback'));
        $this->assertStringNotContainsString('content:', $markup);
    }
}
