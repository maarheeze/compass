<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\View\BadgeType;

class IssuePriorityBadge extends Component
{
    public readonly BadgeType $badgeType;

    public function __construct(
        public readonly IssuePriority $issuePriority,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = match ($issuePriority) {
            IssuePriority::URGENT => BadgeType::DANGER,
            IssuePriority::HIGH => BadgeType::WARNING,
            IssuePriority::MEDIUM => BadgeType::INFO,
            IssuePriority::LOW => BadgeType::NEUTRAL,
        };
    }

    public function render(): View
    {
        return $this->view->make('compass::components.issue-priority-badge');
    }
}
