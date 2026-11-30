<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\RunStatus;
use Maarheeze\Compass\View\BadgeType;

class RunStatusBadge extends Component
{
    public readonly BadgeType $badgeType;

    public function __construct(
        public readonly RunStatus $status,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = match ($status) {
            RunStatus::FAILED => BadgeType::DANGER,
            RunStatus::QUEUED => BadgeType::NEUTRAL,
            RunStatus::RUNNING => BadgeType::INFO,
            RunStatus::SUCCEEDED => BadgeType::SUCCESS,
        };
    }

    public function render(): View
    {
        return $this->view->make('compass::components.run-status-badge');
    }
}
