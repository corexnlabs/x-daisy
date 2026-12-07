<?php

declare(strict_types=1);

namespace XDaisy\Tests\Livewire\Fixtures;

use Livewire\Component;

class ButtonHost extends Component
{
    public function save(): void {}

    public function render(): string
    {
        return <<<'HTML'
        <div>
            <x-ui::button wire:click="save" icon="plus">Save</x-ui::button>
        </div>
        HTML;
    }
}
