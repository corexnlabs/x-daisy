<?php

declare(strict_types=1);

namespace XDaisy\View\Components;

use Illuminate\View\Component;

final class Panel extends Component
{
    // Supply both defaults to @aware so an inner header never reads an outer panel's flags.
    public function __construct(
        public bool|string $collapsible = false,
        public bool|string $fullscreenable = false,
    ) {}

    public function render(): string
    {
        return 'x-ui::components.panel.index';
    }
}
