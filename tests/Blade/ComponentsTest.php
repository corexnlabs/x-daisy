<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use XDaisy\Tests\TestCase;

class ComponentsTest extends TestCase
{
    public function test_livewire_provider_is_not_loaded(): void
    {
        $this->assertFalse($this->app->providerIsLoaded('Livewire\\LivewireServiceProvider'));

        $html = Blade::render('<x-ui::input><input type="text" /></x-ui::input>');

        $this->assertStringNotContainsString('wire:snapshot', $html);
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
                'class="input ',
                'Given name',
            ],
            'otp' => [
                '<x-ui::otp />',
                'otp',
                'class="otp"',
                'type="text"',
            ],
            'countdown' => [
                '<x-ui::countdown />',
                'countdown',
                'class="countdown ',
                'x-for="(part, index) in $countdown.parts"',
            ],
            'tabs' => [
                <<<'BLADE'
                <x-ui::tabs>
                    <x-slot:list>
                        <x-ui::tab name="overview">Overview</x-ui::tab>
                    </x-slot:list>
                    <x-ui::tab-panel name="overview">Panel copy</x-ui::tab-panel>
                </x-ui::tabs>
                BLADE,
                'tabs',
                'tabs tabs-border',
                'Panel copy',
            ],
            'tab' => [
                '<x-ui::tab name="overview">Overview</x-ui::tab>',
                'tab',
                'class="tab"',
                'Overview',
            ],
            'tab panel' => [
                '<x-ui::tab-panel name="overview">Panel copy</x-ui::tab-panel>',
                'tab-panel',
                'class="tab-content ',
                'Panel copy',
            ],
            'dropdown' => [
                <<<'BLADE'
                <x-ui::dropdown placement="end">
                    <x-slot:trigger>
                        <x-ui::dropdown-trigger>Account</x-ui::dropdown-trigger>
                    </x-slot:trigger>
                    <li>Settings</li>
                </x-ui::dropdown>
                BLADE,
                'dropdown',
                'dropdown-end',
                'Settings',
            ],
            'dropdown trigger' => [
                '<x-ui::dropdown-trigger>Account</x-ui::dropdown-trigger>',
                'dropdown-trigger',
                'class="btn"',
                'Account',
            ],
            'dialog' => [
                <<<'BLADE'
                <x-ui::dialog>
                    <x-slot:trigger>
                        <x-ui::dialog-trigger>Edit profile</x-ui::dialog-trigger>
                    </x-slot:trigger>
                    <p>Update the name</p>
                </x-ui::dialog>
                BLADE,
                'dialog',
                'class="modal"',
                'Update the name',
            ],
            'dialog trigger' => [
                '<x-ui::dialog-trigger>Edit profile</x-ui::dialog-trigger>',
                'dialog-trigger',
                'class="btn"',
                'Edit profile',
            ],
            'overlay' => [
                <<<'BLADE'
                <x-ui::overlay placement="end">
                    <x-slot:trigger>
                        <x-ui::overlay-trigger>Filters</x-ui::overlay-trigger>
                    </x-slot:trigger>
                    <li>Active</li>
                </x-ui::overlay>
                BLADE,
                'overlay',
                'dropdown-end',
                'Active',
            ],
            'overlay trigger' => [
                '<x-ui::overlay-trigger>Filters</x-ui::overlay-trigger>',
                'overlay-trigger',
                'class="btn"',
                'Filters',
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

        $this->assertStringContainsString('badge badge-primary badge-soft badge-sm', $html);
        $this->assertMatchesRegularExpression('/<span class="badge badge-primary badge-soft badge-sm">\s*3\s*<\/span>/', $html);
    }

    public function test_badge_renders_start_and_end_icons(): void
    {
        $html = Blade::render('<x-ui::badge icon="check" icon-end="x" color="success">Paid</x-ui::badge>');

        $this->assertStringContainsString('badge badge-success', $html);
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

        $this->assertStringContainsString('btn btn-primary btn-outline btn-sm btn-wide btn-block btn-active btn-disabled', $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('Save', $html);
    }

    public function test_button_renders_start_icon_and_end_badge(): void
    {
        $html = Blade::render('<x-ui::button icon="inbox" badge-end="3">Inbox</x-ui::button>');

        $this->assertLessThan(strpos($html, 'Inbox'), strpos($html, 'i-tabler-inbox'));
        $this->assertLessThan(strpos($html, 'class="badge"'), strpos($html, 'Inbox'));
        $this->assertMatchesRegularExpression('/<span class="badge">\s*3\s*<\/span>/', $html);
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

        $this->assertStringContainsString('btn-square', $html);
        $this->assertStringContainsString('i-tabler-trash', $html);
        $this->assertStringContainsString('aria-label="Delete"', $html);
    }

    public function test_icon_only_circle_button_uses_circle(): void
    {
        $html = Blade::render('<x-ui::button icon="plus" shape="circle" aria-label="Add" />');

        $this->assertStringContainsString('btn-circle', $html);
        $this->assertStringNotContainsString('btn-square', $html);
    }

    public function test_button_forwards_prefixed_attributes_to_nested_components(): void
    {
        $html = Blade::render('<x-ui::button icon="inbox" icon:class="size-4" icon:aria-label="Inbox icon" icon-end="arrow-right" icon-end:class="size-3" badge="2" badge:color="error" badge:variant="soft" badge:icon="bell" badge:icon:class="size-3">Inbox</x-ui::button>');

        $this->assertStringContainsString('class="i-tabler-inbox shrink-0 size-4"', $html);
        $this->assertStringContainsString('aria-label="Inbox icon"', $html);
        $this->assertStringContainsString('class="i-tabler-arrow-right shrink-0 size-3"', $html);
        $this->assertStringContainsString('badge badge-error badge-soft', $html);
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

    public function test_button_with_href_renders_an_anchor(): void
    {
        $html = Blade::render('<x-ui::button variant="outline" icon-end="arrow-right" href="/ui">Next</x-ui::button>');

        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/ui"', $html);
        $this->assertStringContainsString('btn-outline', $html);
        $this->assertStringContainsString('i-tabler-arrow-right', $html);
        $this->assertStringContainsString('Next', $html);
        $this->assertStringNotContainsString('type="button"', $html);
    }
}
