<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners;

use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Notifications\AnonymousNotifiable;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Events\AlertOpened;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedSlackNotification;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\View\Components\AlertSubjectName;
use Webmozart\Assert\Assert;

use function in_array;

readonly class PostAlertToSlack
{
    public function __construct(
        private AlertTypes $alertTypes,
        private CollectorLogger $collectorLogger,
        private Dispatcher $notifications,
        private AlertLevel $slackAlertLevel,
        private string $slackWebhookUrl,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    public function handle(AlertOpened $alertOpened): void
    {
        $alertType = $this->alertTypes->alertType($alertOpened->alert->alert_type_identifier);

        if (!in_array($this->slackAlertLevel, $alertType->level()->andLower(), true)) {
            $this->collectorLogger->debug('Alert not posted to Slack, because its level is below the configured one', [
                'alert_level' => $alertType->level()->value,
                'alert_type' => $alertType->identifier(),
                'slack_alert_level' => $this->slackAlertLevel->value,
            ]);

            return;
        }

        $slackChannel = new AnonymousNotifiable()->route('slack', $this->slackWebhookUrl);
        $this->notifications->send($slackChannel, $this->alertOpenedSlackNotification($alertOpened->alert, $alertType));

        $this->collectorLogger->debug('Alert posted to Slack', [
            'alert_level' => $alertType->level()->value,
            'alert_type' => $alertType->identifier(),
            'slack_alert_level' => $this->slackAlertLevel->value,
        ]);
    }

    private function alertOpenedSlackNotification(Alert $alert, AlertType $alertType): AlertOpenedSlackNotification
    {
        $alertTypeLabel = Assert::string($this->translator->get($alertType->translationKey()));
        $alertSubjectName = new AlertSubjectName($alert->subject, $this->view);
        $alertOpenedSubject = Assert::string($this->translator->get('compass::notification.alert_opened_subject', [
            'type' => $alertTypeLabel,
            'subject' => $alertSubjectName->plainText(),
        ]));

        return new AlertOpenedSlackNotification(
            $alertType->level(),
            Assert::string($this->translator->get($alertType->level()->labelKey())),
            $alertOpenedSubject,
            $this->urlGenerator->route(RouteName::ALERT->value, $alert),
        );
    }
}
