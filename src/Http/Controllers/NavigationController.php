<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;

readonly class NavigationController
{
    public function __construct(
        private ViewFactory $view,
    ) {
    }

    public function alertButton(): View
    {
        return $this->view->make('compass::components.navigation-alert-button');
    }
}
