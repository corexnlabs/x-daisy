<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use XDaisy\Tests\TestCase;

class ComponentsTest extends TestCase
{
    public function test_retired_component_tags_are_no_longer_registered(): void
    {
        $removed = [
            'accordion-item', 'bento-item', 'breadcrumb-item', 'calendar-day', 'carousel-item',
            'option', 'date-preset', 'description-list-item', 'dialog-trigger', 'dock-item',
            'dropdown-trigger', 'filter-option', 'footer-title', 'list-item', 'megamenu-item',
            'menu-item', 'mockup-code-line', 'overlay-trigger', 'resizable-handle', 'resizable-panel',
            'stat', 'step', 'tab', 'tab-panel', 'timeline-item',
            'tags-input', 'number-input', 'file-input', 'otp',
            'mockup-browser', 'mockup-phone', 'mockup-window', 'mockup-code', 'mockup-code.line',
            'date-picker', 'date-picker.preset', 'color-picker',
            'json-viewer', 'diff-viewer', 'hover-3d', 'hover-gallery',
        ];

        foreach ($removed as $tag) {
            try {
                Blade::compileString("<x-ui::{$tag} />");
                $this->fail("Legacy component [ui::{$tag}] still resolves.");
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString("[ui::{$tag}]", $exception->getMessage());
            }
        }
    }

    public function test_livewire_provider_is_not_loaded(): void
    {
        $this->assertFalse($this->app->providerIsLoaded('Livewire\\LivewireServiceProvider'));

        $html = Blade::render('<x-ui::input><input type="text" /></x-ui::input>');

        $this->assertStringNotContainsString('wire:snapshot', $html);
    }

    public function test_modal_backdrops_keep_the_surrounding_form_and_its_submit_button(): void
    {
        $html = Blade::render(<<<'BLADE'
            <form id="booking" wire:submit="save">
                <x-ui::dialog>Details</x-ui::dialog>
                <x-ui::overlay><li>Filters</li></x-ui::overlay>
                <x-ui::combobox name="owner"><x-ui::combobox.option value="ada">Ada</x-ui::combobox.option></x-ui::combobox>
                <x-ui::picker.date name="arrival" />
                <button type="submit">Save</button>
            </form>
            BLADE);
        $page = HTMLDocument::createFromString('<!doctype html>'.$html);

        $this->assertCount(1, $page->querySelectorAll('form'));
        $this->assertCount(4, $page->querySelectorAll('#booking dialog[wire\\:ignore\\.self]'));
        $this->assertCount(3, $page->querySelectorAll('#booking dialog button[type="button"].daisy-modal-backdrop'));
        $this->assertNotNull($page->querySelector('#booking select[name="owner"]'));
        $this->assertNotNull($page->querySelector('#booking button[type="submit"]'));
    }

    #[DataProvider('components')]
    public function test_component_renders_hook_class_and_slot(string $blade, string $hook, string $class, string $slot): void
    {
        $html = Blade::render($blade);

        $this->assertStringContainsString('x-as="'.$hook.'"', $html);
        $this->assertStringContainsString($class, $html);
        $this->assertStringContainsString($slot, $html);
        $this->assertStringNotContainsString('wire:snapshot', $html);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function components(): array
    {
        return [
            'input' => [
                '<x-ui::input><span>Given name</span></x-ui::input>',
                'input',
                'class="daisy-input ',
                'Given name',
            ],
            'otp' => [
                '<x-ui::input.otp />',
                'otp',
                'class="daisy-otp ',
                'type="text"',
            ],
            'countdown' => [
                '<x-ui::countdown />',
                'countdown',
                'class="daisy-countdown ',
                'x-for="(part, index) in $countdown.parts"',
            ],
            'tabs' => [
                <<<'BLADE'
                <x-ui::tabs>
                    <x-slot:list>
                        <x-ui::tabs.tab name="overview">Overview</x-ui::tabs.tab>
                    </x-slot:list>
                    <x-ui::tabs.panel name="overview">Panel copy</x-ui::tabs.panel>
                </x-ui::tabs>
                BLADE,
                'tabs',
                'daisy-tabs daisy-tabs-border',
                'Panel copy',
            ],
            'tab' => [
                '<x-ui::tabs.tab name="overview">Overview</x-ui::tabs.tab>',
                'tab',
                'class="daisy-tab"',
                'Overview',
            ],
            'tab panel' => [
                '<x-ui::tabs.panel name="overview">Panel copy</x-ui::tabs.panel>',
                'tab-panel',
                'class="daisy-tab-content ',
                'Panel copy',
            ],
            'dropdown' => [
                <<<'BLADE'
                <x-ui::dropdown placement="end">
                    <x-slot:trigger>
                        <x-ui::dropdown.trigger>Account</x-ui::dropdown.trigger>
                    </x-slot:trigger>
                    <li>Settings</li>
                </x-ui::dropdown>
                BLADE,
                'dropdown',
                'dropdown-end',
                'Settings',
            ],
            'dropdown trigger' => [
                '<x-ui::dropdown.trigger>Account</x-ui::dropdown.trigger>',
                'dropdown-trigger',
                'class="daisy-btn"',
                'Account',
            ],
            'dialog' => [
                <<<'BLADE'
                <x-ui::dialog>
                    <x-slot:trigger>
                        <x-ui::dialog.trigger>Edit profile</x-ui::dialog.trigger>
                    </x-slot:trigger>
                    <p>Update the name</p>
                </x-ui::dialog>
                BLADE,
                'dialog',
                'class="daisy-modal"',
                'Update the name',
            ],
            'dialog trigger' => [
                '<x-ui::dialog.trigger>Edit profile</x-ui::dialog.trigger>',
                'dialog-trigger',
                'class="daisy-btn"',
                'Edit profile',
            ],
            'overlay' => [
                <<<'BLADE'
                <x-ui::overlay placement="end">
                    <x-slot:trigger>
                        <x-ui::overlay.trigger>Filters</x-ui::overlay.trigger>
                    </x-slot:trigger>
                    <li>Active</li>
                </x-ui::overlay>
                BLADE,
                'overlay',
                'dropdown-end',
                'Active',
            ],
            'overlay trigger' => [
                '<x-ui::overlay.trigger>Filters</x-ui::overlay.trigger>',
                'overlay-trigger',
                'class="daisy-btn"',
                'Filters',
            ],
            'textarea' => [
                '<x-ui::textarea label="Bio" placeholder="Bio" />',
                'input',
                'class="daisy-textarea w-full ',
                'placeholder="Bio"',
            ],
            'select' => [
                '<x-ui::select label="Owner"><option value="ada">Ada</option></x-ui::select>',
                'input',
                'class="daisy-select w-full ',
                'Ada',
            ],
            'progress' => [
                '<x-ui::progress max="100" />',
                'progress',
                'class="daisy-progress"',
                'max="100"',
            ],
        ];
    }

    public function test_icon_renders_a_tabler_class(): void
    {
        $html = Blade::render('<x-ui::icon name="plus" />');

        $this->assertStringContainsString('class="i-tabler-plus shrink-0"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    public function test_icon_with_a_label_is_not_hidden(): void
    {
        $html = Blade::render('<x-ui::icon name="tabler:home" aria-label="Home" />');

        $this->assertStringContainsString('i-tabler-home', $html);
        $this->assertStringContainsString('aria-label="Home"', $html);
        $this->assertStringNotContainsString('aria-hidden', $html);
    }

    public function test_badge_renders_modifiers_and_text(): void
    {
        $html = Blade::render('<x-ui::badge color="primary" variant="soft" size="sm">3</x-ui::badge>');

        $this->assertStringContainsString('daisy-badge daisy-badge-primary daisy-badge-soft daisy-badge-sm', $html);
        $this->assertMatchesRegularExpression('/<span class="daisy-badge daisy-badge-primary daisy-badge-soft daisy-badge-sm">\s*3\s*<\/span>/', $html);
    }

    public function test_badge_renders_start_and_end_icons(): void
    {
        $html = Blade::render('<x-ui::badge icon="check" icon-end="x" color="success">Paid</x-ui::badge>');

        $this->assertStringContainsString('daisy-badge daisy-badge-success', $html);
        $this->assertLessThan(strpos($html, 'Paid'), strpos($html, 'i-tabler-check'));
        $this->assertLessThan(strpos($html, 'i-tabler-x'), strpos($html, 'Paid'));
        $this->assertStringNotContainsString('icon-end=', $html);
    }

    public function test_badge_slot_replaces_the_icon_prop(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::badge icon="plus" icon:class="size-8">
                <x-slot:icon><x-ui::icon name="check" /></x-slot:icon>
                Save
            </x-ui::badge>
        BLADE);

        $this->assertStringContainsString('i-tabler-check', $html);
        $this->assertStringNotContainsString('i-tabler-plus', $html);
        $this->assertStringNotContainsString('size-8', $html);
    }

    public function test_badge_forwards_icon_attributes_to_the_matching_icon(): void
    {
        $html = Blade::render('<x-ui::badge icon="check" icon:class="size-4" icon-end="x" icon-end:class="size-3">Paid</x-ui::badge>');

        $this->assertStringContainsString('class="i-tabler-check shrink-0 size-4"', $html);
        $this->assertStringContainsString('class="i-tabler-x shrink-0 size-3"', $html);
        $this->assertStringNotContainsString('icon:class', $html);
    }

    public function test_button_renders_daisy_classes(): void
    {
        $html = Blade::render('<x-ui::button color="primary" variant="outline" size="sm" wide block active disabled>Save</x-ui::button>');

        $this->assertStringContainsString('daisy-btn daisy-btn-primary daisy-btn-outline daisy-btn-sm daisy-btn-wide daisy-btn-block daisy-btn-active daisy-btn-disabled', $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('Save', $html);
    }

    public function test_button_renders_start_icon_and_end_badge(): void
    {
        $html = Blade::render('<x-ui::button icon="inbox" badge-end="3">Inbox</x-ui::button>');

        $this->assertLessThan(strpos($html, 'Inbox'), strpos($html, 'i-tabler-inbox'));
        $this->assertLessThan(strpos($html, 'class="daisy-badge"'), strpos($html, 'Inbox'));
        $this->assertMatchesRegularExpression('/<span class="daisy-badge">\s*3\s*<\/span>/', $html);
    }

    public function test_button_slot_replaces_the_icon_prop(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::button icon="plus">
                <x-slot:icon><x-ui::icon name="check" /></x-slot:icon>
                Save
            </x-ui::button>
        BLADE);

        $this->assertStringContainsString('i-tabler-check', $html);
        $this->assertStringNotContainsString('i-tabler-plus', $html);
    }

    public function test_icon_only_button_is_square(): void
    {
        $html = Blade::render('<x-ui::button icon="trash" aria-label="Delete" />');

        $this->assertStringContainsString('daisy-btn-square', $html);
        $this->assertStringContainsString('i-tabler-trash', $html);
        $this->assertStringContainsString('aria-label="Delete"', $html);
    }

    public function test_icon_only_circle_button_uses_circle(): void
    {
        $html = Blade::render('<x-ui::button icon="plus" shape="circle" aria-label="Add" />');

        $this->assertStringContainsString('daisy-btn-circle', $html);
        $this->assertStringNotContainsString('daisy-btn-square', $html);
    }

    public function test_button_forwards_prefixed_attributes_to_nested_components(): void
    {
        $html = Blade::render('<x-ui::button icon="inbox" icon:class="size-4" icon:aria-label="Inbox icon" icon-end="arrow-right" icon-end:class="size-3" badge="2" badge:color="error" badge:variant="soft" badge:icon="bell" badge:icon:class="size-3">Inbox</x-ui::button>');

        $this->assertStringContainsString('class="i-tabler-inbox shrink-0 size-4"', $html);
        $this->assertStringContainsString('aria-label="Inbox icon"', $html);
        $this->assertStringContainsString('class="i-tabler-arrow-right shrink-0 size-3"', $html);
        $this->assertStringContainsString('daisy-badge daisy-badge-error daisy-badge-soft', $html);
        $this->assertStringContainsString('class="i-tabler-bell shrink-0 size-3"', $html);
        $this->assertStringNotContainsString('icon:class', $html);
        $this->assertStringNotContainsString('badge:color', $html);
        $this->assertStringNotContainsString('color="error"', $html);

        preg_match('/<button\b[^>]*>/', $html, $button);

        $this->assertStringNotContainsString('size-4', $button[0]);
    }

    public function test_button_forwards_end_badge_icon_attributes(): void
    {
        $html = Blade::render('<x-ui::button badge-end="Next" badge-end:icon-end="arrow-right" badge-end:icon-end:class="size-3">Go</x-ui::button>');

        $this->assertStringContainsString('class="i-tabler-arrow-right shrink-0 size-3"', $html);
        $this->assertLessThan(strpos($html, 'i-tabler-arrow-right'), strpos($html, 'Next'));
        $this->assertStringNotContainsString('badge-end:', $html);
    }

    public function test_input_renders_label_description_and_adornments(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::input label="Email" label-end="Optional" description="Work email" description-end="0/120" icon="mail" badge-end="New" color="primary" size="sm">
                <input type="email" class="grow" />
            </x-ui::input>
        BLADE);

        $this->assertStringNotContainsString('<fieldset', $html);
        $this->assertStringContainsString('data-input-label', $html);
        $this->assertStringContainsString('daisy-input daisy-input-primary daisy-input-sm w-full', $html);
        $this->assertStringContainsString('data-[input-invalid=true]:daisy-input-error!', $html);
        $this->assertLessThan(strpos($html, 'class="daisy-input '), strpos($html, 'Email'));
        $this->assertLessThan(strpos($html, 'Optional'), strpos($html, 'Email'));
        $this->assertLessThan(strpos($html, 'i-tabler-mail'), strpos($html, 'class="daisy-input '));
        $this->assertLessThan(strpos($html, 'type="email"'), strpos($html, 'i-tabler-mail'));
        $this->assertLessThan(strpos($html, 'class="daisy-badge daisy-badge-xs"'), strpos($html, 'type="email"'));
        $this->assertLessThan(strpos($html, 'Work email'), strpos($html, 'i-tabler-mail'));
        $this->assertLessThan(strpos($html, '0/120'), strpos($html, 'Work email'));
        $this->assertStringNotContainsString('$input.clear()', $html);
        $this->assertStringNotContainsString('label-end=', $html);
    }

    public function test_input_clearable_renders_a_clear_icon_button(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::input clearable>
                <input type="text" />
            </x-ui::input>
        BLADE);

        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('aria-label="Clear"', $html);
        $this->assertStringContainsString('x-on:click="$input.clear({ focus: true })"', $html);
        $this->assertStringContainsString('x-bind:disabled="!$input.writable || !$input.hasValue"', $html);
        $this->assertStringContainsString('i-tabler-x', $html);
        $this->assertLessThan(strpos($html, 'i-tabler-x'), strpos($html, 'type="text"'));
    }

    public function test_input_clear_icon_can_be_replaced(): void
    {
        $html = Blade::render('<x-ui::input clearable clear-icon="circle-x"><input type="text" /></x-ui::input>');

        $this->assertStringContainsString('i-tabler-circle-x', $html);
        $this->assertStringNotContainsString('i-tabler-x"', $html);
    }

    public function test_input_forwards_prefixed_attributes(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::input
                label="Email"
                label:class="underline"
                label-end="Optional"
                label-end:class="text-xs"
                description="Work email"
                description:class="italic"
                description-end="0/120"
                description-end:class="tabular-nums"
                icon="mail"
                icon:class="size-4"
                badge-end="New"
                badge-end:color="error"
                clearable
                clear:aria-label="Reset"
                clear:class="opacity-70"
            >
                <input type="email" />
            </x-ui::input>
        BLADE);

        $this->assertStringContainsString('class="text-sm font-medium underline"', $html);
        $this->assertStringContainsString('text-xs">Optional', $html);
        $this->assertStringContainsString('class="daisy-label italic"', $html);
        $this->assertStringContainsString('class="daisy-label ms-auto tabular-nums"', $html);
        $this->assertStringContainsString('class="i-tabler-mail shrink-0 size-4"', $html);
        $this->assertStringContainsString('daisy-badge daisy-badge-error', $html);
        $this->assertStringContainsString('aria-label="Reset"', $html);
        $this->assertStringContainsString('opacity-70', $html);
        $this->assertStringNotContainsString('label:class', $html);
        $this->assertStringNotContainsString('clear:class', $html);
        $this->assertStringNotContainsString('aria-label="Clear"', $html);

        preg_match('/<div\b[^>]*x-as="input"[^>]*>/', $html, $host);

        $this->assertStringNotContainsString('size-4', $host[0]);
        $this->assertStringNotContainsString('underline', $host[0]);
    }

    public function test_input_slot_replaces_the_label_prop(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::input label="Email" description="Work email">
                <x-slot:label-end><abbr title="Optional">Opt</abbr></x-slot:label-end>
                <x-slot:description-end><span>0/120</span></x-slot:description-end>
                <input type="email" />
            </x-ui::input>
        BLADE);

        $this->assertStringContainsString('Email', $html);
        $this->assertStringContainsString('<abbr title="Optional">Opt</abbr>', $html);
        $this->assertStringContainsString('Work email', $html);
        $this->assertStringContainsString('<span>0/120</span>', $html);
    }

    public function test_textarea_keeps_directives_on_the_field_and_attributes_on_the_control(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::textarea
                label="Bio"
                label-end="Optional"
                description="Public"
                description-end="0/120"
                color="primary"
                variant="ghost"
                size="sm"
                class="max-w-xs"
                x-model="bio"
                wire:model="bio"
                name="bio"
                rows="4"
                placeholder="Bio"
            />
        BLADE);

        preg_match('/<div\b[^>]*x-as="input"[^>]*>/', $html, $host);
        preg_match('/<textarea\b[^>]*>/', $html, $textarea);

        $this->assertStringContainsString('x-as="input"', $host[0]);
        $this->assertStringContainsString('x-model="bio"', $host[0]);
        $this->assertStringContainsString('wire:model="bio"', $host[0]);
        $this->assertStringContainsString('max-w-xs', $host[0]);
        $this->assertStringContainsString('daisy-textarea daisy-textarea-primary daisy-textarea-ghost daisy-textarea-sm w-full', $textarea[0]);
        $this->assertStringContainsString('name="bio"', $textarea[0]);
        $this->assertStringContainsString('rows="4"', $textarea[0]);
        $this->assertStringContainsString('placeholder="Bio"', $textarea[0]);
        $this->assertStringContainsString('data-[input-invalid=true]:daisy-input-error!', $html);
        $this->assertStringNotContainsString('x-model', $textarea[0]);
        $this->assertStringNotContainsString('wire:model', $textarea[0]);
        $this->assertStringContainsString('Optional', $html);
        $this->assertStringContainsString('Public', $html);
        $this->assertStringContainsString('0/120', $html);
        $this->assertStringNotContainsString('x-as="select"', $html);
    }

    public function test_select_renders_a_placeholder_option_and_leaves_directives_on_the_field(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::select label="Owner" placeholder="Choose" x-model="owner" name="owner">
                <option value="ada">Ada</option>
            </x-ui::select>
        BLADE);

        preg_match('/<div\b[^>]*x-as="input"[^>]*>/', $html, $host);
        preg_match('/<select\b[^>]*>/', $html, $select);

        $this->assertStringContainsString('x-as="input"', $host[0]);
        $this->assertStringContainsString('x-model="owner"', $host[0]);
        $this->assertStringNotContainsString('x-model', $select[0]);
        $this->assertStringContainsString('name="owner"', $select[0]);
        $this->assertStringContainsString('class="daisy-select w-full ', $html);
        $this->assertStringContainsString('data-[input-invalid=true]:daisy-input-error!', $html);
        $this->assertStringContainsString('<option value="" disabled selected>Choose</option>', $html);
        $this->assertStringContainsString('<option value="ada">Ada</option>', $html);
        $this->assertStringNotContainsString('x-as="select"', $html);
    }

    public function test_checkbox_puts_the_model_on_the_control_and_an_error_replaces_the_color(): void
    {
        $html = Blade::render('<x-ui::checkbox label="Remember me" description="Stay signed in" color="primary" size="sm" name="remember" x-model="remember" />');

        preg_match('/<input\b[^>]*>/', $html, $input);

        $this->assertStringContainsString('type="checkbox"', $input[0]);
        $this->assertStringContainsString('daisy-checkbox daisy-checkbox-primary daisy-checkbox-sm', $input[0]);
        $this->assertStringContainsString('x-model="remember"', $input[0]);
        $this->assertStringContainsString('name="remember"', $input[0]);
        $this->assertStringContainsString('Remember me', $html);
        $this->assertStringContainsString('Stay signed in', $html);
        $this->assertStringNotContainsString('x-as=', $html);

        $invalid = Blade::render('<x-ui::checkbox label="Accept" color="primary" description="Required to continue" error="Please accept" />');

        $this->assertStringContainsString('daisy-checkbox-error', $invalid);
        $this->assertStringNotContainsString('daisy-checkbox-primary', $invalid);
        $this->assertStringContainsString('Please accept', $invalid);
        $this->assertStringNotContainsString('Required to continue', $invalid);
    }

    public function test_radio_and_toggle_render_their_native_controls(): void
    {
        $radio = Blade::render('<x-ui::radio name="size" value="sm" label="Small" color="accent" size="lg" />');
        $toggle = Blade::render('<x-ui::toggle label="Alerts" color="success" wire:model="alerts" />');

        preg_match('/<input\b[^>]*>/', $radio, $radioInput);
        preg_match('/<input\b[^>]*>/', $toggle, $toggleInput);

        $this->assertStringContainsString('type="radio"', $radioInput[0]);
        $this->assertStringContainsString('daisy-radio daisy-radio-accent daisy-radio-lg', $radioInput[0]);
        $this->assertStringContainsString('name="size"', $radioInput[0]);
        $this->assertStringContainsString('value="sm"', $radioInput[0]);
        $this->assertStringContainsString('Small', $radio);
        $this->assertStringContainsString('type="checkbox"', $toggleInput[0]);
        $this->assertStringContainsString('daisy-toggle daisy-toggle-success', $toggleInput[0]);
        $this->assertStringContainsString('wire:model="alerts"', $toggleInput[0]);
        $this->assertStringNotContainsString('x-as=', $radio);
        $this->assertStringNotContainsString('x-as=', $toggle);
    }

    public function test_range_and_file_input_keep_the_model_on_the_control(): void
    {
        $range = Blade::render('<x-ui::range label="Volume" color="primary" size="md" min="0" max="100" x-model.number="volume" vertical />');
        $file = Blade::render('<x-ui::input.file label="Avatar" color="neutral" variant="ghost" size="xs" accept="image/*" wire:model="avatar" error="Choose a file" />');

        preg_match('/<input\b[^>]*>/', $range, $rangeInput);
        preg_match('/<input\b[^>]*>/', $file, $fileInput);
        preg_match('/<fieldset\b[^>]*>/', $range, $fieldset);

        $this->assertStringContainsString('type="range"', $rangeInput[0]);
        $this->assertStringContainsString('daisy-range daisy-range-primary daisy-range-md daisy-range-vertical', $rangeInput[0]);
        $this->assertStringContainsString('x-model.number="volume"', $rangeInput[0]);
        $this->assertStringContainsString('min="0"', $rangeInput[0]);
        $this->assertStringNotContainsString('w-full', $rangeInput[0]);
        $this->assertStringNotContainsString('x-model', $fieldset[0]);
        $this->assertStringContainsString('Volume', $range);
        $this->assertStringContainsString('type="file"', $fileInput[0]);
        $this->assertStringContainsString('daisy-file-input daisy-file-input-error daisy-file-input-ghost daisy-file-input-xs w-full', $fileInput[0]);
        $this->assertStringContainsString('accept="image/*"', $fileInput[0]);
        $this->assertStringContainsString('wire:model="avatar"', $fileInput[0]);
        $this->assertStringContainsString('Choose a file', $file);
        $this->assertStringNotContainsString('daisy-file-input-neutral', $file);
        $this->assertStringNotContainsString('x-as=', $range);
        $this->assertStringNotContainsString('x-as=', $file);
    }

    public function test_progress_renders_a_bar_or_a_radial_meter(): void
    {
        $bar = Blade::render('<x-ui::progress color="primary" x-model="amount" max="100" class="w-56" />');
        $radial = Blade::render('<x-ui::progress radial color="primary" size="5rem" thickness="4px" x-model="amount" max="100" />');
        $labeled = Blade::render('<x-ui::progress radial><span>Done</span></x-ui::progress>');

        preg_match('/<progress\b[^>]*>/', $bar, $progress);

        $this->assertStringContainsString('x-as="progress"', $progress[0]);
        $this->assertStringContainsString('daisy-progress daisy-progress-primary', $progress[0]);
        $this->assertStringContainsString('x-model="amount"', $progress[0]);
        $this->assertStringContainsString('max="100"', $progress[0]);
        $this->assertStringContainsString('w-56', $progress[0]);
        $this->assertStringContainsString('daisy-radial-progress', $radial);
        $this->assertStringContainsString('text-primary', $radial);
        $this->assertStringContainsString('role="progressbar"', $radial);
        $this->assertStringContainsString('--daisy-size: 5rem;', $radial);
        $this->assertStringContainsString('--daisy-thickness: 4px;', $radial);
        $this->assertStringContainsString('$progress.percentage', $radial);
        $this->assertStringContainsString('Math.round($progress.percentage)', $radial);
        $this->assertStringContainsString('Done', $labeled);
        $this->assertStringNotContainsString('Math.round($progress.percentage)', $labeled);
        $this->assertStringNotContainsString('daisy-progress-primary', $radial);
    }

    public function test_combobox_keeps_the_model_on_the_field_and_the_name_on_the_hidden_control(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::combobox
                label="Owner"
                description="Release owner"
                placeholder="Choose"
                color="primary"
                variant="ghost"
                size="sm"
                class="max-w-xs"
                x-model="owner"
                wire:model="owner"
                name="owner"
                required
                multiple
                searchable
                max-selection-shown="2"
                filter="manual"
            >
                <x-ui::combobox.option value="ada" label="Ada">Ada</x-ui::combobox.option>
            </x-ui::combobox>
        BLADE);

        preg_match('/<fieldset\b[^>]*>/', $html, $fieldset);
        preg_match('/<button\b[^>]*>/', $html, $trigger);
        preg_match('/<select\b[^>]*>/', $html, $control);

        $this->assertStringContainsString('data-combobox', $fieldset[0]);
        $this->assertStringContainsString('x-as="select"', $fieldset[0]);
        $this->assertStringContainsString('x-model="owner"', $fieldset[0]);
        $this->assertStringContainsString('wire:model="owner"', $fieldset[0]);
        $this->assertStringContainsString('multiple', $fieldset[0]);
        $this->assertStringContainsString('filter="manual"', $fieldset[0]);
        $this->assertStringContainsString('max-w-xs', $fieldset[0]);
        $this->assertStringContainsString('daisy-fieldset w-full', $fieldset[0]);
        $this->assertStringNotContainsString('daisy-dropdown', $fieldset[0]);
        $this->assertStringNotContainsString('name="owner"', $fieldset[0]);
        $this->assertStringContainsString('data-combobox-trigger', $trigger[0]);
        $this->assertStringContainsString('x-as="overlay-trigger"', $trigger[0]);
        $this->assertStringContainsString('daisy-input daisy-input-primary daisy-input-ghost daisy-input-sm', $trigger[0]);
        $this->assertStringContainsString('h-auto min-h-(--daisy-size) py-0.5', $trigger[0]);
        $this->assertStringContainsString("'daisy-input-error': \$select.invalid", $trigger[0]);
        $this->assertStringContainsString('$overlay.presentation === \'dialog\' ? \'dialog\' : \'listbox\'', $trigger[0]);
        $this->assertStringNotContainsString('x-model', $trigger[0]);
        $this->assertStringContainsString('x-as="select-control"', $control[0]);
        $this->assertStringContainsString('name="owner"', $control[0]);
        $this->assertStringContainsString('required', $control[0]);
        $this->assertStringContainsString('multiple', $control[0]);
        $this->assertStringNotContainsString('x-model', $control[0]);
        $this->assertStringNotContainsString('wire:model', $control[0]);
        $this->assertMatchesRegularExpression('/<select\b[^>]*>\s*<template x-for="option in \$select\.formOptions" x-bind:key="option\.value">\s*<option\b/', $html);
        $this->assertStringContainsString('data-combobox-search', $html);
        $this->assertStringContainsString('data-combobox-values', $html);
        $this->assertStringContainsString('x-as="overlay"', $html);
        $this->assertStringContainsString('@input.stop', $html);
        $this->assertStringContainsString('@change.stop', $html);
        $this->assertStringContainsString('mode="adaptive"', $html);
        $this->assertStringNotContainsString('breakpoint=', $html);
        $this->assertStringContainsString('x-as="overlay-panel"', $html);
        $this->assertStringContainsString('anchored', $html);
        $this->assertStringContainsString('data-combobox-close', $html);
        $this->assertStringContainsString('data-combobox-done', $html);
        $this->assertSame(1, substr_count($html, 'role="listbox"'));
        $this->assertStringContainsString('index &lt; 2', $html);
        $this->assertStringContainsString('Choose', $html);
        $this->assertStringContainsString('Release owner', $html);
        $this->assertStringContainsString('No options found', $html);
        $this->assertStringContainsString('ArrowDown', $html);
        $this->assertStringContainsString('$select.validationMessage', $html);
    }

    public function test_combobox_selection_search_and_empty_slots_replace_the_defaults(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::combobox label="Editors" searchable>
                <x-slot:selection>Chosen people</x-slot:selection>
                <x-slot:search><input type="search" data-custom-search /></x-slot:search>
                <x-slot:empty>Nobody matches</x-slot:empty>
                <x-slot:prepend>At</x-slot:prepend>
                <x-ui::combobox.option value="ada">Ada</x-ui::combobox.option>
            </x-ui::combobox>
        BLADE);

        $this->assertStringContainsString('Chosen people', $html);
        $this->assertStringContainsString('data-custom-search', $html);
        $this->assertStringContainsString('Nobody matches', $html);
        $this->assertStringContainsString('At', $html);
        $this->assertStringNotContainsString('data-combobox-values', $html);
        $this->assertStringNotContainsString('data-combobox-search', $html);
        $this->assertStringNotContainsString('No options found', $html);
        $this->assertStringNotContainsString('data-combobox-done', $html);
        $this->assertStringContainsString('i-tabler-chevron-down', $html);
    }

    public function test_combobox_can_force_a_dialog_and_a_breakpoint(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::combobox label="City" mode="dialog" breakpoint="md">
                <x-ui::combobox.option value="oslo">Oslo</x-ui::combobox.option>
            </x-ui::combobox>
        BLADE);

        $this->assertStringContainsString('mode="dialog"', $html);
        $this->assertStringContainsString('breakpoint="md"', $html);
        $this->assertSame(1, substr_count($html, 'role="listbox"'));
        $this->assertSame(1, substr_count($html, 'x-as="option"'));
    }

    public function test_combobox_endpoint_authors_search_results_and_feedback(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::combobox endpoint="/people?team=core" search-debounce="80" min-search-length="2" name="person">
                <x-slot:loading>Searching for people</x-slot:loading>
                <x-slot:load-error>Search failed</x-slot:load-error>
            </x-ui::combobox>
            BLADE);

        $this->assertMatchesRegularExpression('/<fieldset\b[^>]*endpoint="\/people\?team=core"[^>]*search-debounce="80"[^>]*min-search-length="2"/', $html);
        $this->assertStringContainsString('data-combobox-search', $html);
        $this->assertStringContainsString('x-for="result in $select.remote.options" x-bind:key="result.value"', $html);
        $this->assertStringContainsString('x-bind:data-x-option-value="result.value"', $html);
        $this->assertStringContainsString('x-text="result.label"', $html);
        $this->assertStringContainsString('x-on:click="$select.remote.retry();', $html);
        $this->assertStringContainsString('Searching for people', $html);
        $this->assertStringContainsString('Search failed', $html);
    }

    public function test_option_forwards_row_attributes_separately_from_button_attributes(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::combobox.option value="ada" row:wire:key="person-ada" row:class="option-row" data-action="choose">Ada</x-ui::combobox.option>
            BLADE);

        $this->assertMatchesRegularExpression('/<li\b[^>]*wire:key="person-ada"[^>]*class="option-row"/', $html);
        $this->assertMatchesRegularExpression('/<button\b[^>]*data-action="choose"/', $html);
        $this->assertStringNotContainsString('row:wire:key', $html);
    }

    public function test_option_renders_a_selection_template_and_keeps_the_row_text(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::combobox.option value="ada" label="Ada Lovelace" description="Platform" keywords="math" selected>
                <x-slot:prepend><span>AL</span></x-slot:prepend>
                <x-slot:selection><strong>Ada</strong></x-slot:selection>
                Ada Lovelace
            </x-ui::combobox.option>
        BLADE);

        preg_match('/<li\b[^>]*>/', $html, $option);
        preg_match('/<button\b[^>]*>/', $html, $button);

        $this->assertStringContainsString('x-as="option"', $option[0]);
        $this->assertStringContainsString('value="ada"', $option[0]);
        $this->assertStringContainsString('label="Ada Lovelace"', $option[0]);
        $this->assertStringContainsString('description="Platform"', $option[0]);
        $this->assertStringContainsString('keywords="math"', $option[0]);
        $this->assertStringContainsString('selected', $option[0]);
        $this->assertStringContainsString('role="option"', $button[0]);
        $this->assertStringContainsString('daisy-menu-active', $button[0]);
        $this->assertStringContainsString('Ada Lovelace', $html);
        $this->assertStringContainsString('Platform', $html);
        $this->assertStringContainsString('AL', $html);
        $this->assertStringContainsString('data-x-option-selection', $html);
        $this->assertStringContainsString('<strong>Ada</strong>', $html);
        $this->assertStringContainsString('data-x-option-affix', $html);
        $this->assertStringContainsString('i-tabler-check', $html);
    }

    public function test_file_upload_keeps_wire_model_on_the_field_and_name_on_the_input(): void
    {
        $livewire = Blade::render(<<<'BLADE'
            <x-ui::file-upload
                label="Photos"
                description="Chosen pictures"
                class="max-w-lg"
                name="photos"
                accept="image/*"
                multiple
                required
                capture="user"
                wire:model="photos"
                max-file-size="2048"
            />
        BLADE);
        $form = Blade::render('<x-ui::file-upload label="Avatar" name="avatar" accept="image/*" />');

        preg_match('/<fieldset\b[^>]*>/', $livewire, $fieldset);
        preg_match('/<input\b[^>]*>/', $livewire, $livewireInput);
        preg_match('/<input\b[^>]*>/', $form, $formInput);

        $this->assertStringContainsString('data-file-upload', $fieldset[0]);
        $this->assertStringContainsString('x-as="file-upload"', $fieldset[0]);
        $this->assertStringContainsString('wire:ignore', $fieldset[0]);
        $this->assertStringContainsString('wire:model="photos"', $fieldset[0]);
        $this->assertStringContainsString('multiple', $fieldset[0]);
        $this->assertStringContainsString('accept="image/*"', $fieldset[0]);
        $this->assertStringContainsString('max-file-size="2048"', $fieldset[0]);
        $this->assertStringContainsString('max-w-lg', $fieldset[0]);
        $this->assertStringContainsString('daisy-fieldset w-full', $fieldset[0]);
        $this->assertStringNotContainsString('name="photos"', $fieldset[0]);
        $this->assertStringContainsString('x-as="file-control"', $livewireInput[0]);
        $this->assertStringContainsString('type="file"', $livewireInput[0]);
        $this->assertStringContainsString('accept="image/*"', $livewireInput[0]);
        $this->assertStringContainsString('multiple', $livewireInput[0]);
        $this->assertStringContainsString('required', $livewireInput[0]);
        $this->assertStringContainsString('capture="user"', $livewireInput[0]);
        $this->assertStringContainsString('class="sr-only"', $livewireInput[0]);
        $this->assertStringNotContainsString('name=', $livewireInput[0]);
        $this->assertStringNotContainsString('wire:model', $livewireInput[0]);
        $this->assertStringContainsString('data-x-file-dropzone', $livewire);
        $this->assertStringContainsString('Drop files here', $livewire);
        $this->assertStringContainsString('Chosen pictures', $livewire);
        $this->assertStringContainsString('$fileUpload.validationMessage', $livewire);
        $this->assertStringContainsString('i-tabler-cloud-upload', $livewire);
        $this->assertStringContainsString('name="avatar"', $formInput[0]);
        $this->assertStringContainsString('Drop a file here', $form);
        $this->assertStringNotContainsString('wire:model', $form);
        $this->assertStringNotContainsString('x-as=', Blade::render('<x-ui::input.file />'));
    }

    public function test_file_upload_slots_replace_the_dropzone_row_and_empty_state(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui::file-upload>
                <x-slot:dropzone>Bring files</x-slot:dropzone>
                <x-slot:file><span data-custom-file>Row</span></x-slot:file>
                <x-slot:empty>Nothing yet</x-slot:empty>
                <x-slot:prepend>Left</x-slot:prepend>
                <x-slot:append>Right</x-slot:append>
            </x-ui::file-upload>
        BLADE);

        $this->assertStringContainsString('Bring files', $html);
        $this->assertStringContainsString('data-custom-file', $html);
        $this->assertStringContainsString('Nothing yet', $html);
        $this->assertStringContainsString('Left', $html);
        $this->assertStringContainsString('Right', $html);
        $this->assertStringContainsString('data-x-file-dropzone', $html);
        $this->assertStringContainsString('x-for="item in $fileUpload.items"', $html);
        $this->assertStringContainsString('get $file()', $html);
        $this->assertStringContainsString('$fileUpload.count === 0', $html);
        $this->assertStringNotContainsString('Drop a file here', $html);
        $this->assertStringNotContainsString('>Remove<', $html);
        $this->assertStringNotContainsString('i-tabler-cloud-upload', $html);
    }

    public function test_button_with_href_renders_an_anchor(): void
    {
        $html = Blade::render('<x-ui::button variant="outline" icon-end="arrow-right" href="/ui">Next</x-ui::button>');

        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/ui"', $html);
        $this->assertStringContainsString('daisy-btn-outline', $html);
        $this->assertStringContainsString('i-tabler-arrow-right', $html);
        $this->assertStringContainsString('Next', $html);
        $this->assertStringNotContainsString('type="button"', $html);
    }
}
