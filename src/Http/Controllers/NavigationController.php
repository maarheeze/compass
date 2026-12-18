<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Http\Requests\DataNavigationTabsRequest;
use Maarheeze\Compass\Http\Requests\OperationNavigationTabsRequest;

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

    public function dataTabs(DataNavigationTabsRequest $dataNavigationTabsRequest): View
    {
        return $this->view->make('compass::components.navigation-data-tabs', [
            'activeDataNavigationTab' => $dataNavigationTabsRequest->activeDataNavigationTab(),
        ]);
    }

    public function operationTabs(OperationNavigationTabsRequest $operationNavigationTabsRequest): View
    {
        return $this->view->make('compass::components.navigation-operation-tabs', [
            'activeOperationNavigationTab' => $operationNavigationTabsRequest->activeOperationNavigationTab(),
        ]);
    }
}
