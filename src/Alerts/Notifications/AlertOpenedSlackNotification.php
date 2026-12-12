<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\SlackAttachment;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;
use Maarheeze\Compass\Alerts\AlertLevel;

use function sprintf;

class AlertOpenedSlackNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly AlertLevel $alertLevel,
        public readonly string $alertLevelLabel,
        public readonly string $alertOpenedSubject,
        public readonly string $alertUrl,
    ) {
    }

    public function toSlack(AnonymousNotifiable $notifiable): SlackMessage
    {
        return new SlackMessage()->attachment(function (SlackAttachment $slackAttachment): void {
            $slackAttachment
                ->color($this->color())
                ->fallback($this->alertOpenedSubject)
                ->title($this->alertOpenedSubject)
                ->content(sprintf('%s · %s', $this->alertLevelLabel, $this->alertUrl));
        });
    }

    /**
     * @return list<string>
     */
    public function via(AnonymousNotifiable $notifiable): array
    {
        return ['slack'];
    }

    private function color(): string
    {
        return match ($this->alertLevel) {
            AlertLevel::CRITICAL => 'danger',
            AlertLevel::NOTICE => '#dddddd',
            AlertLevel::WARNING => 'warning',
        };
    }
}
