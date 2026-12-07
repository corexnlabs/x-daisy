<?php

declare(strict_types=1);

namespace XDaisy\Tests;

use Livewire\LivewireServiceProvider;
use XDaisy\XDaisyServiceProvider;

abstract class LivewireTestCase extends TestCase
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            XDaisyServiceProvider::class,
            LivewireServiceProvider::class,
        ];
    }
}
