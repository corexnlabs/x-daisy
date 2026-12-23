<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class CatalogFormsTest extends TestCase
{
    public function test_otp_renders_one_accessible_control_and_authored_cells(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::input.otp length="4" name="code" value="0123" required joined invalid
                size="sm" color="primary" class="custom" wire:model.live="code"
                aria-label="Forwarded label" input:aria-label="Verification code" cell:class="rounded-md" />
            <x-ui::input.otp />
            BLADE);

        $label = $page->querySelector('label.daisy-otp.daisy-otp-sm.daisy-otp-joined.daisy-otp-error.custom');
        $this->assertSame('code', $label->getAttribute('wire:model.live'));
        $this->assertCount(8, $label->querySelectorAll('span.rounded-md[data-otp-cell][aria-hidden="true"]'));
        $this->assertCount(4, $label->querySelectorAll('span[data-otp-cell]:not([hidden])'));
        $this->assertNotNull($label->querySelector('span[data-otp-last]:nth-child(4)'));
        $this->assertCount(1, $label->querySelectorAll('input'));
        $input = $label->querySelector('input');
        $this->assertSame('Verification code', $input->getAttribute('aria-label'));
        $this->assertSame('true', $input->getAttribute('aria-invalid'));
        $this->assertSame('0123', $input->getAttribute('value'));
        $this->assertSame('code', $input->getAttribute('name'));
        $this->assertSame('[0-9]{4}', $input->getAttribute('pattern'));
        $this->assertSame('one-time-code', $input->getAttribute('autocomplete'));
        $this->assertTrue($input->hasAttribute('required'));
        $this->assertCount(6, $page->querySelectorAll('label[length="6"] > span:not([hidden])'));
    }

    public function test_form_components_preserve_native_controls_and_forward_attributes(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::fieldset disabled legend:id="fallback" legend:class="font-bold">
                <x-slot:legend id="legend" class="text-primary">Delivery</x-slot:legend>
                <x-ui::theme-controller theme="dark" label="Dark" type="radio" name="theme" checked />
            </x-ui::fieldset>
            <x-ui::rating name="score" :value="2.5" half clearable option:class="bg-warning" />
            <x-ui::filter as="form" id="filter">
                <x-ui::filter.option name="filter" value="" label="All" reset />
            </x-ui::filter>
            <x-ui::input label="Username" validator>
                <input required aria-describedby="hint">
                <x-slot:validation-hint id="hint">Enter a username</x-slot:validation-hint>
            </x-ui::input>
            BLADE);

        $this->assertNotNull($page->querySelector('fieldset[disabled] > legend#legend.font-bold.text-primary'));
        $this->assertNotNull($page->querySelector('input.daisy-theme-controller[type="radio"][value="dark"][checked]'));
        $this->assertCount(11, $page->querySelectorAll('.daisy-rating-half > input[name="score"]'));
        $this->assertNotNull($page->querySelector('input.bg-warning.daisy-mask-half-1[value="2.5"][checked]'));
        $this->assertNotNull($page->querySelector('form#filter.daisy-filter input.daisy-filter-reset[aria-label="All"]'));
        $this->assertNotNull($page->querySelector('div.daisy-validator > input[aria-describedby="hint"]'));
        $this->assertNotNull($page->querySelector('div.daisy-validator + p.daisy-validator-hint#hint'));
    }

    private function renderComponent(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
