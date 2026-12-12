<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertReason;
use Webmozart\Assert\Assert;

class AlertReasonLabel extends Component
{
    public readonly string $label;

    public function __construct(
        AlertReason $alertReason,
        Translator $translator,
        private readonly ViewFactory $view,
    ) {
        $this->label = Assert::string($translator->get($alertReason->translationKey, $this->replacements($alertReason)));
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-reason-label');
    }

    /**
     * @return array<string, string>
     */
    private function replacements(AlertReason $alertReason): array
    {
        if ($alertReason->value === null) {
            return [];
        }

        return ['value' => $alertReason->value];
    }
}
