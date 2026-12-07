<?php

declare(strict_types=1);

namespace XDaisy\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use XDaisy\XDaisyServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            XDaisyServiceProvider::class,
        ];
    }
}
