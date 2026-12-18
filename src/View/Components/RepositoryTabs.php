<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\RepositoryNavigationTab;

class RepositoryTabs extends Component
{
    public readonly ?RepositoryNavigationTab $activeRepositoryNavigationTab;

    public function __construct(
        public readonly Repository $repository,
        Request $request,
        private readonly ViewFactory $view,
    ) {
        $this->activeRepositoryNavigationTab = RepositoryNavigationTab::activeOn($request);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.repository-tabs');
    }
}
