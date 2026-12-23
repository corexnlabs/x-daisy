<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class DaisyPrefixTest extends TestCase
{
    public function test_only_package_classes_are_prefixed_before_merging(): void
    {
        config(['x-daisy.prefix' => 'legacy-']);
        $html = Blade::render(<<<'BLADE'
            <x-ui::button color="primary" size="sm" badge="3" badge:class="daisy-badge-lg badge"
                class="btn daisy-btn-wide mt-4" icon="plus">Save</x-ui::button>
            <x-ui::card size="xs" body:class="card-body custom">
                <x-slot:title class="card-title">My card</x-slot:title>
                <x-ui::input size="sm" label="Name" control:class="input" native:class="input-lg" />
            </x-ui::card>
            <x-ui::tooltip content:class="tooltip" content:id="old">
                <x-slot:content class="tooltip-content" id="new">Details</x-slot:content>
                Help
            </x-ui::tooltip>
            BLADE);
        $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        foreach ([
            '.daisy-btn.daisy-btn-primary.daisy-btn-sm.btn.daisy-btn-wide.mt-4 .i-tabler-plus',
            '.daisy-btn .daisy-badge.daisy-badge-lg.badge',
            '.daisy-card.daisy-card-xs .daisy-card-body.card-body.custom .daisy-card-title.card-title',
            '.daisy-input.daisy-input-sm.input input.input-lg',
            '.daisy-tooltip #new.daisy-tooltip-content.tooltip.tooltip-content',
        ] as $selector) {
            $this->assertNotNull($page->querySelector($selector), $selector);
        }
        $this->assertStringNotContainsString('daisy-badge-xs', $html);
        $this->assertStringNotContainsString('daisy-daisy-', $html);
    }

    public function test_variants_selectors_and_variables_follow_the_prefix(): void
    {
        $html = html_entity_decode(Blade::render(<<<'BLADE'
            <x-ui::dropdown size="sm" placement="bottom-end">
                <x-slot:trigger><x-ui::dropdown.trigger>Open</x-ui::dropdown.trigger></x-slot:trigger>
                <x-ui::menu.item active>One</x-ui::menu.item>
            </x-ui::dropdown>
            <x-ui::input.otp length="4" joined />
            <x-ui::progress radial size="6rem" thickness="4px" />
            <x-ui::countdown />
            <x-ui::textarea />
            <x-ui::combobox><x-ui::combobox.option value="1">One</x-ui::combobox.option></x-ui::combobox>
            BLADE));
        foreach ([
            'daisy-dropdown-bottom daisy-dropdown-end', 'daisy-dropdown-open', 'daisy-menu-active',
            '[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-sm',
            '[:where(&)>:where([data-ui-surface-trigger])]:daisy-btn-sm',
            'var(--daisy-stride)', 'var(--ui-otp-length)', 'var(--radius-field)', 'daisy-otp-joined',
            '--daisy-size:', '--daisy-thickness:', '--daisy-value:', '--daisy-digits:',
            'data-[input-invalid=true]:daisy-input-error!',
            'daisy-modal-box', 'daisy-input-error', 'x-as="select-control"',
        ] as $token) {
            $this->assertStringContainsString($token, $html);
        }
    }
}
