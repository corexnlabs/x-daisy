<?php

declare(strict_types=1);

namespace XDaisy\Tests\Livewire;

use Livewire\Livewire;
use XDaisy\Tests\Livewire\Fixtures\ButtonHost;
use XDaisy\Tests\Livewire\Fixtures\Host;
use XDaisy\Tests\LivewireTestCase;

class ComponentsTest extends LivewireTestCase
{
    public function test_components_render_inside_livewire_and_keep_wire_model(): void
    {
        $this->assertTrue($this->app->providerIsLoaded('Livewire\\LivewireServiceProvider'));

        $html = Livewire::test(Host::class)->html();

        $this->assertStringContainsString('x-as="input"', $html);
        $this->assertStringContainsString('wire:model="name"', $html);
        $this->assertStringContainsString('Given name', $html);
        $this->assertStringContainsString('x-as="otp"', $html);
        $this->assertStringContainsString('wire:model="code"', $html);
        $this->assertStringContainsString('x-as="countdown"', $html);
        $this->assertStringContainsString('x-as="tabs"', $html);
        $this->assertStringContainsString('Overview', $html);
        $this->assertStringContainsString('Panel copy', $html);
        $this->assertStringContainsString('x-as="dropdown"', $html);
        $this->assertStringContainsString('daisy-dropdown-end', $html);
        $this->assertStringContainsString('Settings', $html);
        $this->assertStringContainsString('x-as="dialog"', $html);
        $this->assertStringContainsString('Update the name', $html);
        $this->assertStringContainsString('x-as="overlay"', $html);
        $this->assertStringContainsString('x-as="overlay-panel"', $html);
        $this->assertStringContainsString('Active', $html);
    }

    public function test_button_keeps_wire_click_inside_livewire(): void
    {
        $html = Livewire::test(ButtonHost::class)->html();

        $this->assertStringContainsString('wire:click="save"', $html);
        $this->assertStringContainsString('i-tabler-plus', $html);
        $this->assertStringContainsString('Save', $html);
    }
}
