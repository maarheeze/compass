<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\View\OperationNavigationTab;

class NavigationOperationTabs extends Component
{
    public readonly ?OperationNavigationTab $activeOperationNavigationTab;

    public function __construct(
        Request $request,
        private readonly ViewFactory $view,
    ) {
        $this->activeOperationNavigationTab = OperationNavigationTab::activeOn($request);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.navigation-operation-tabs');
    }
}
