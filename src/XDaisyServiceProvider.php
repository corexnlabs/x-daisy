<?php

declare(strict_types=1);

namespace XDaisy;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use XDaisy\View\Components\Panel;

class XDaisyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom($this->viewPath(), 'x-ui');

        $this->publishes([
            $this->viewPath() => resource_path('views/vendor/x-ui'),
        ], 'x-ui-views');

        Blade::anonymousComponentPath($this->componentPath(), 'ui');
        Blade::component(Panel::class, 'ui::panel');
    }

    protected function viewPath(): string
    {
        return dirname(__DIR__).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
    }

    protected function componentPath(): string
    {
        $published = resource_path('views/vendor/x-ui/components');

        if (is_dir($published)) {
            return $published;
        }

        return $this->viewPath().DIRECTORY_SEPARATOR.'components';
    }
}
