<?php

declare(strict_types=1);

namespace XDaisy\Tests\Livewire\Fixtures;

use Livewire\Component;

class Host extends Component
{
    public string $name = 'Ada';

    public string $code = '';

    public function render(): string
    {
        return <<<'HTML'
        <div>
            <x-ui::input wire:model="name">
                <span>Given name</span>
            </x-ui::input>
            <x-ui::input.otp wire:model="code" />
            <x-ui::countdown />
            <x-ui::tabs>
                <x-slot:list>
                    <x-ui::tabs.tab name="overview">Overview</x-ui::tabs.tab>
                </x-slot:list>
                <x-ui::tabs.panel name="overview">Panel copy</x-ui::tabs.panel>
            </x-ui::tabs>
            <x-ui::dropdown placement="end">
                <x-slot:trigger>
                    <x-ui::dropdown.trigger>Account</x-ui::dropdown.trigger>
                </x-slot:trigger>
                <li>Settings</li>
            </x-ui::dropdown>
            <x-ui::dialog>
                <x-slot:trigger>
                    <x-ui::dialog.trigger>Edit profile</x-ui::dialog.trigger>
                </x-slot:trigger>
                <p>Update the name</p>
            </x-ui::dialog>
            <x-ui::overlay placement="end">
                <x-slot:trigger>
                    <x-ui::overlay.trigger>Filters</x-ui::overlay.trigger>
                </x-slot:trigger>
                <li>Active</li>
            </x-ui::overlay>
        </div>
        HTML;
    }
}
