<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertLevel;
use Webmozart\Assert\Assert;

use function sprintf;

class NotificationLevelLabel extends Component
{
    public readonly string $label;

    public function __construct(
        ?AlertLevel $alertLevel,
        Translator $translator,
        private readonly ViewFactory $view,
    ) {
        $labelKey = match ($alertLevel) {
            null => 'compass::notification-level.NOTHING',
            default => sprintf('compass::notification-level.%s', $alertLevel->name),
        };
        $this->label = Assert::string($translator->get($labelKey));
    }

    public function render(): View
    {
        return $this->view->make('compass::components.notification-level-label');
    }
}
