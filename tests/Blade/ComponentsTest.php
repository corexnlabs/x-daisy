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
}
