<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LogicException;
use Maarheeze\Compass\Collector\MissingState;
use Maarheeze\Compass\View\BadgeType;

class MissingLabel extends Component
{
    public readonly BadgeType $badgeType;

    public function __construct(
        public readonly MissingState $missingState,
        private readonly ViewFactory $view,
    ) {
        $this->badgeType = match ($missingState) {
            MissingState::COLLECTED => throw new LogicException(),
            MissingState::IGNORED => BadgeType::NEUTRAL,
            MissingState::MISSING => BadgeType::WARNING,
        };
    }

    public function render(): View
    {
        return $this->view->make('compass::components.missing-label');
    }
}
