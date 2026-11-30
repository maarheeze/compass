<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\MissingState;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;

class SubjectName extends Component
{
    public readonly MissingState $missingState;

    public function __construct(
        public readonly Repository|Site $subject,
        private readonly ViewFactory $view,
    ) {
        $this->missingState = $subject->missingState();
    }

    public function render(): View
    {
        return $this->view->make('compass::components.subject-name');
    }
}
