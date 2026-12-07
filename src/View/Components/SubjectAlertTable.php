<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\View\AlertRowTarget;

class SubjectAlertTable extends Component
{
    public readonly AlertRowTarget $alertRowTarget;

    public function __construct(
        public readonly AlertCollection $alerts,
        private readonly ViewFactory $view,
    ) {
        $this->alertRowTarget = AlertRowTarget::ALERT;
    }

    public function render(): View
    {
        return $this->view->make('compass::components.subject-alert-table');
    }
}
