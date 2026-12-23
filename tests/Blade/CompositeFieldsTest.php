<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class CompositeFieldsTest extends TestCase
{
    public function test_number_field_uses_one_native_control_and_forwards_stepper_attributes(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::input.number name="units" native:name="quantity" label="Quantity" size="lg" min="0" max="3" step="0.25"
                wire:model.live="quantity" error-display="inline" increment:class="font-bold" increment:data-part="fallback">
                <x-slot:increment data-part="plus" class="daisy-btn-primary">More</x-slot:increment>
            </x-ui::input.number>
            <x-ui::input.number name="fraction" step="any" />
            BLADE);

        $field = $page->querySelector('[wire\\:model\\.live="quantity"]');
        $this->assertSame('number-input', $field->getAttribute('x-as'));
        $this->assertCount(1, $field->querySelectorAll('input'));
        $this->assertNotNull($field->querySelector('input[type="number"][name="quantity"][min="0"][max="3"][step="0.25"]'));
        $this->assertNotNull($field->querySelector('button.daisy-btn-primary.font-bold[data-part="plus"]'));
        $this->assertCount(0, $page->querySelectorAll('[data-part="fallback"]'));
        $this->assertCount(0, $page->querySelectorAll('[x-as="number-input"]:has([name="fraction"]) button'));
    }

    public function test_joined_steppers_follow_actions_and_side_steppers_surround_the_input(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::input.number badge-end="kg" clearable />
            <x-ui::input.number steppers="sides" decrement-icon="chevron-down" increment-icon="chevron-up" />
            BLADE);

        $group = $page->querySelector('.daisy-badge + button[aria-label="Clear"] + .daisy-join:last-child');
        $this->assertNotNull($group);
        $this->assertNotNull($group->querySelector('.daisy-join-item:first-child[aria-label="Decrease"] .i-tabler-minus'));
        $this->assertNotNull($group->querySelector('.daisy-join-item:last-child[aria-label="Increase"] .i-tabler-plus'));
        $this->assertNotNull($page->querySelector('button:has(.i-tabler-chevron-down) + input + button:has(.i-tabler-chevron-up)'));
    }

    public function test_stepper_slots_override_only_the_matching_icon(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::input.number steppers="joined" decrement-icon="arrow-down" increment-icon="arrow-up">
                <x-slot:increment>More</x-slot:increment>
            </x-ui::input.number>
            BLADE);

        $this->assertNotNull($page->querySelector('.daisy-join .i-tabler-arrow-down'));
        $this->assertNull($page->querySelector('.i-tabler-arrow-up'));
        $this->assertSame('More', trim($page->querySelector('button[aria-label="Increase"]')->textContent));
    }

    public function test_tags_editor_and_repeated_values_have_separate_markup(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::input.tags label="Topics" name="topics[]" :value="['Blade']" required readonly max="4" x-model="topics"
                native:id="topic-editor" native:form="post" chip:class="text-primary" remove:data-part="remove" />
            BLADE);

        $host = $page->querySelector('[x-model="topics"]');
        $this->assertSame('tags-input:$input', $host->getAttribute('x-as'));
        $this->assertSame('4', $host->getAttribute('data-tags-max'));
        $this->assertNotNull($host->querySelector('label[for="topic-editor"]'));
        $this->assertNotNull($host->querySelector('input#topic-editor[form="post"][readonly][aria-required="true"]:not([name])'));
        $template = $host->querySelector('template');
        $this->assertSame('tag', $template->getAttribute('x-bind:key'));
        $items = HTMLDocument::createFromString($template->innerHTML, LIBXML_NOERROR);
        $this->assertNotNull($items->querySelector('input[type="hidden"][name="topics[]"][form="post"]'));
        $this->assertNotNull($items->querySelector('.text-primary button[data-part="remove"]'));
    }

    public function test_repeater_templates_custom_rows_and_forwards_action_and_row_attributes(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::repeater name="entries" min="0" max="3" label="Entries" row-key="id" x-model="entries"
                rows:data-list="custom" row:class="font-bold" row:data-part="fallback" remove:aria-label="Delete entry">
                <x-slot:row class="text-primary" data-part="custom-row">
                    <input type="text" x-model="row.data.title">
                </x-slot:row>
                <x-slot:add class="daisy-btn-primary">Add entry</x-slot:add>
            </x-ui::repeater>
            BLADE);

        $host = $page->querySelector('fieldset[x-as="repeater"][x-model="entries"]');
        $this->assertSame('id', $host->getAttribute('data-repeater-row-key'));
        $this->assertNotNull($host->querySelector('[data-list="custom"]'));
        $this->assertNotNull($host->querySelector('button.daisy-btn-primary[data-repeater-add]'));
        $template = $host->querySelector('template');
        $this->assertSame('row.key', $template->getAttribute('x-bind:key'));
        $row = HTMLDocument::createFromString($template->innerHTML, LIBXML_NOERROR);
        $this->assertNotNull($row->querySelector('.font-bold.text-primary[data-part="custom-row"] input'));
        $this->assertNotNull($row->querySelector('button[aria-label="Delete entry"]:not([x-bind\\:aria-label])'));
    }

    public function test_resizable_preserves_authored_panels_handle_and_binding(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::resizable direction="vertical" min="25" max="70" value="65" x-model="split" class="h-56">
                <x-ui::resizable.panel id="primary" class="p-3">Primary panel</x-ui::resizable.panel>
                <x-ui::resizable.handle aria-label="Resize preview" class="ring-1">Grip</x-ui::resizable.handle>
                <x-ui::resizable.panel>Preview</x-ui::resizable.panel>
            </x-ui::resizable>
            BLADE);

        $group = $page->querySelector('.h-56[x-as="resizable"][x-model="split"][data-direction="vertical"]');
        $this->assertSame('65', $group->getAttribute('data-resizable-value'));
        $this->assertCount(2, $group->querySelectorAll('[data-resizable-panel]'));
        $this->assertNotNull($group->querySelector('#primary.p-3 + [role="separator"].ring-1[aria-label="Resize preview"]'));
        $this->assertSame('Grip', trim($group->querySelector('[role="separator"]')->textContent));
    }

    private function render(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
