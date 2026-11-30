<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\View\BadgeType;

class Badge extends Component
{
    public readonly BadgeType $badgeType;

    public function __construct(
        string $type,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = BadgeType::from($type);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.badge');
    }
}
