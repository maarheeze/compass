<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\ServerNavigationTab;

class ServerTabs extends Component
{
    public readonly ?ServerNavigationTab $activeServerNavigationTab;

    public function __construct(
        public readonly Server $server,
        Request $request,
        private readonly ViewFactory $view,
    ) {
        $this->activeServerNavigationTab = ServerNavigationTab::activeOn($request);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.server-tabs');
    }
}
