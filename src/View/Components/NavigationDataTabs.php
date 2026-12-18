<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\View\DataNavigationTab;

class NavigationDataTabs extends Component
{
    public readonly ?DataNavigationTab $activeDataNavigationTab;

    public function __construct(
        Request $request,
        private readonly ViewFactory $view,
    ) {
        $this->activeDataNavigationTab = DataNavigationTab::activeOn($request);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.navigation-data-tabs');
    }
}
