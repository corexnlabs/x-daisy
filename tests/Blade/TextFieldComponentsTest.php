<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class TextFieldComponentsTest extends TestCase
{
    public function test_textarea_has_escaped_default_text_native_attributes_and_inline_feedback(): void
    {
        $text = "\nBring <agenda> &amp; notes.\nReview the room.";
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::textarea id="former-id" label="Booking notes" name="old" native:id="notes"
                native:name="notes" rows="4" :value="$text" required validator
                description="Use a complete sentence" description:id="help" native:aria-describedby="external"
                root:id="note-host" control:class="max-w-lg" control:x-bind:class="appearance"
                clearable clear-action:aria-label="Clear booking notes" error-display="inline" error="Fill out the notes"
                error-action:aria-label="Report the notes error">
                <x-slot:validation-hint id="hint">Notes are required.</x-slot:validation-hint>
            </x-ui::textarea>
            BLADE, ['text' => $text]);

        $host = $page->querySelector('div#note-host[x-as="input"]');
        $this->assertNull($page->querySelector('fieldset'));
        $this->assertNotNull($host->querySelector('label[for="notes"]'));
        $field = $host->querySelector('textarea#notes.daisy-textarea.daisy-validator[required]');
        $this->assertSame($text, $field->textContent);
        $this->assertSame('notes', $field->getAttribute('name'));
        $this->assertFalse($field->hasAttribute('value'));
        $this->assertSame('external help note-host-error', $field->getAttribute('aria-describedby'));
        $this->assertSame('true', $field->getAttribute('aria-invalid'));
        $shell = $host->querySelector('[data-input-shell].max-w-lg');
        $this->assertSame('appearance', $shell->getAttribute('x-bind:class'));
        $this->assertNotNull($shell->querySelector('button[aria-label="Report the notes error"]'));
        $this->assertNotNull($shell->querySelector('button[aria-label="Clear booking notes"]'));
        $this->assertNotNull($host->querySelector('[data-input-error-message].sr-only'));
        $this->assertNotNull($host->querySelector('div.daisy-validator + p.daisy-validator-hint#hint'));
    }

    public function test_native_value_attribute_takes_precedence_for_textarea_defaults(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::textarea value="Old" :native:value="$text" />
            BLADE, ['text' => 'A &amp; B </textarea>']);

        $this->assertSame('A &amp; B </textarea>', $page->querySelector('textarea')->textContent);
        $this->assertCount(1, $page->querySelectorAll('textarea'));
    }

    public function test_multiple_select_preserves_authored_options_and_forwards_field_parts(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::select id="people" label="Attendees" color="accent" variant="ghost" size="sm"
                name="people[]" native:size="4" multiple required placeholder="Choose"
                x-model="people" wire:model.live="people" error-display="both" error="Choose more"
                append:class="font-bold" append:data-region="fallback" error-message:class="underline">
                <optgroup label="Facilitators">
                    <option value="ada" selected>Ada</option>
                    <option value="grace">Grace</option>
                </optgroup>
                <x-slot:append data-region="actions" class="text-primary"><a href="/schedule">Schedule</a></x-slot:append>
                <x-slot:error-message id="message" class="text-sm">Include a facilitator.</x-slot:error-message>
            </x-ui::select>
            BLADE);

        $host = $page->querySelector('div[data-input-feedback]');
        $this->assertSame('people', $host->getAttribute('x-model'));
        $this->assertSame('people', $host->getAttribute('wire:model.live'));
        $this->assertNotNull($host->querySelector('label[for="people"]'));
        $field = $host->querySelector('select#people.daisy-select.daisy-select-accent.daisy-select-ghost.daisy-select-sm[required][multiple]');
        $this->assertSame('people[]', $field->getAttribute('name'));
        $this->assertSame('4', $field->getAttribute('size'));
        $this->assertFalse($field->hasAttribute('wire:model.live'));
        $this->assertNull($field->querySelector('option[value=""]'));
        $this->assertNotNull($field->querySelector('optgroup > option[value="ada"][selected]'));
        $this->assertNotNull($host->querySelector('[data-input-listbox="true"] button[aria-label="Show validation error"]'));
        $this->assertNotNull($host->querySelector('[data-region="actions"].font-bold.text-primary > a[href="/schedule"]'));
        $this->assertNull($host->querySelector('label a'));
        $this->assertSame('message', $field->getAttribute('aria-describedby'));
        $this->assertNotNull($host->querySelector('#message.underline[data-input-error-message]'));
    }

    public function test_named_native_slots_preserve_a_single_authored_control(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::textarea label="Agenda" label:for="agenda" icon="clipboard">
                <x-slot:native><textarea id="agenda" name="agenda">First item</textarea></x-slot:native>
            </x-ui::textarea>
            <x-ui::select label="Room" label:for="rooms" badge="Optional">
                <x-slot:native><select id="rooms" name="rooms"><option value="oak">Oak</option></select></x-slot:native>
            </x-ui::select>
            BLADE);

        $this->assertCount(1, $page->querySelectorAll('textarea'));
        $this->assertCount(1, $page->querySelectorAll('select'));
        $this->assertNotNull($page->querySelector('label[for="agenda"]'));
        $this->assertNotNull($page->querySelector('.daisy-textarea textarea#agenda'));
        $this->assertNotNull($page->querySelector('label[for="rooms"]'));
        $this->assertNotNull($page->querySelector('.daisy-select select#rooms option[value="oak"]'));
        $this->assertNotNull($page->querySelector('.i-tabler-clipboard'));
        $this->assertSame('Optional', trim($page->querySelector('.daisy-badge')->textContent));
    }

    public function test_field_accessories_share_the_shell_and_only_the_tags_editor_wraps(): void
    {
        $page = $this->renderComponent(<<<'BLADE'
            <x-ui::input icon="search" badge-end="New" clearable />
            <x-ui::number-input icon="hash" badge-end="kg" clearable />
            <x-ui::tags-input icon="tag" badge-end="New" clearable />
            <x-ui::textarea icon="notes" badge-end="New" clearable />
            <x-ui::select icon="users" badge-end="New" clearable error-display="inline">
                <option>Ada</option>
            </x-ui::select>
            BLADE);

        $shells = $page->querySelectorAll('[data-input-shell].daisy-input');
        $this->assertCount(5, $shells);
        foreach ($shells as $shell) {
            $this->assertNotNull($shell->querySelector('[data-input-shell] > [data-input-icon]'));
            $this->assertNotNull($shell->querySelector('[data-input-shell] > .daisy-badge + button[aria-label="Clear"]'));
            $this->assertCount(1, $shell->querySelectorAll('[data-input-control]'));
        }
        $this->assertNotNull($page->querySelector('[data-input-shell] > [data-input-tags] > template + input'));
        $this->assertNotNull($page->querySelector('[data-input-shell] > select ~ [data-input-error-indicator][hidden]'));
    }

    private function renderComponent(string $blade, array $data = []): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade, $data), LIBXML_NOERROR);
    }
}
