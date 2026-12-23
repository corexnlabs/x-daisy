<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class ColorPickerTest extends TestCase
{
    public function test_adaptive_picker_has_one_panel_and_named_control_with_forwarding(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::picker.color id="accent" label="Accent" name="old" native:name="accent_color" native:form="theme"
                value="#AbC" size="sm" color="secondary" x-model="accent" wire:model.live="accent"
                trigger:class="font-bold" panel:id="accent-panel" hue:class="custom-hue"
                hex:id="accent-hex" hex:aria-describedby="external" apply:class="uppercase"
                :swatches="[['value' => 'fff', 'label' => 'Paper'], ['value' => 'invalid'], '#ffffff']">
                <x-slot:apply data-part="confirm" class="italic">Use color</x-slot:apply>
            </x-ui::picker.color>
            BLADE);

        $host = $page->querySelector('#accent[x-as="color-picker"][x-model="accent"]');
        $this->assertSame('accent', $host->getAttribute('wire:model.live'));
        $this->assertCount(1, $host->querySelectorAll('dialog'));
        $this->assertCount(1, $host->querySelectorAll('[name]'));
        $this->assertNotNull($host->querySelector('input[type="hidden"][name="accent_color"][form="theme"][value="#aabbcc"]'));
        $this->assertNotNull($host->querySelector('button.font-bold.daisy-input-sm.daisy-input-secondary[aria-controls="accent-panel"]'));
        $this->assertNotNull($host->querySelector('input#accent-hex[aria-describedby="external"]'));
        $this->assertNotNull($host->querySelector('label[for="accent-hex"]'));
        $this->assertNotNull($host->querySelector('input.daisy-range-sm.custom-hue[data-color-picker-channel="hue"]'));
        $this->assertCount(1, $host->querySelectorAll('button[aria-pressed][aria-label="Paper"]'));
        $this->assertSame('Use color', trim($host->querySelector('button[data-part="confirm"].uppercase.italic')->textContent));
    }

    public function test_inline_picker_omits_panel_and_empty_palette_and_preserves_readonly_form_value(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::picker.color mode="inline" name="accent" value="bad value" :swatches="[]" readonly />
            BLADE);

        $this->assertNotNull($page->querySelector('[data-color-inline] [role="group"]'));
        $this->assertNull($page->querySelector('dialog'));
        $this->assertNull($page->querySelector('fieldset'));
        $this->assertNotNull($page->querySelector('input[type="hidden"][name="accent"][value="#6366f1"]:not([disabled])'));
        $this->assertNotNull($page->querySelector('input[type="text"][readonly]'));
        $this->assertCount(3, $page->querySelectorAll('input[type="range"][disabled]'));
    }

    private function render(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
