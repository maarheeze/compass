<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\AlertHistoryEntry;

class AlertHistoryEntryRow extends Component
{
    public readonly string $alertUrl;

    public function __construct(
        public readonly AlertHistoryEntry $alertHistoryEntry,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->alertUrl = $urlGenerator->route(RouteName::ALERT->value, $alertHistoryEntry->alert);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-history-entry-row');
    }
}
