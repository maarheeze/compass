<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertAssigner;
use Maarheeze\Compass\Alerts\AlertDoneMarker;
use Maarheeze\Compass\Alerts\AlertMuter;
use Maarheeze\Compass\Alerts\AlertReopener;
use Maarheeze\Compass\Authentication\AuthenticatedUser;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\View\AlertRowTarget;

class AlertRowActions extends Component
{
    public function __construct(
        public readonly Alert $alert,
        public readonly AlertRowTarget $alertRowTarget,
        private readonly AlertAssigner $alertAssigner,
        private readonly AlertDoneMarker $alertDoneMarker,
        private readonly AlertMuter $alertMuter,
        private readonly AlertReopener $alertReopener,
        private readonly AuthenticatedUser $authenticatedUser,
        private readonly ViewFactory $view,
    ) {
    }

    public function assignedToMe(): Alert
    {
        return $this->alertAssigner->assignedToMe($this->alert, $this->authenticatedUser->user());
    }

    public function markedDone(): Alert
    {
        return $this->alertDoneMarker->markedDone($this->alert);
    }

    public function muted(): Alert
    {
        return $this->alertMuter->muted($this->alert);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-row-actions');
    }

    public function reopened(): Alert
    {
        return $this->alertReopener->reopened($this->alert);
    }

    public function unassigned(): Alert
    {
        return $this->alertAssigner->unassigned($this->alert);
    }

    public function unmuted(): Alert
    {
        return $this->alertMuter->unmuted($this->alert);
    }
}
