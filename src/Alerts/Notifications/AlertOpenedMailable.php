<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Notifications;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Mail\Mailable;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\View\Components\AlertSubjectName;
use Webmozart\Assert\Assert;

class AlertOpenedMailable extends Mailable
{
    public function __construct(
        public readonly Alert $alert,
        public readonly AlertType $alertType,
    ) {
    }

    public function build(Translator $translator, ViewFactory $view): void
    {
        $alertTypeLabel = Assert::string($translator->get($this->alertType->translationKey()));
        $alertSubjectName = new AlertSubjectName($this->alert->subject, $view);
        $subjectName = $alertSubjectName->plainText();
        $subject = Assert::string($translator->get('compass::notification.alert_opened_subject', [
            'type' => $alertTypeLabel,
            'subject' => $subjectName,
        ]));

        $this
            ->subject($subject)
            ->text('compass::mail.alert-opened', [
                'alertSubjectName' => $subjectName,
                'alertTypeLabel' => $alertTypeLabel,
            ]);
    }
}
