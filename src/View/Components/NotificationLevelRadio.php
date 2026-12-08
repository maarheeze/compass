<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;

class NotificationLevelRadio extends Component
{
    public readonly bool $isChosen;

    public function __construct(
        public readonly NotificationChannel $notificationChannel,
        public readonly ?AlertLevel $alertLevel,
        NotificationSubscriptionCollection $notificationSubscriptions,
        private readonly ViewFactory $view,
    ) {
        $this->isChosen = $notificationSubscriptions->alertLevel($notificationChannel) === $alertLevel;
    }

    public function render(): View
    {
        return $this->view->make('compass::components.notification-level-radio');
    }
}
