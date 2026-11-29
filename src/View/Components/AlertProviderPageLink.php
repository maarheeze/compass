<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\ProviderPage;
use Maarheeze\Compass\Models\Alert;

class AlertProviderPageLink extends Component
{
    public readonly ?string $providerPageTranslationKey;
    public readonly ?string $providerPageUrl;

    public function __construct(
        Alert $alert,
        AlertTypes $alertTypes,
        private readonly ViewFactory $view,
    ) {
        $alertType = $alertTypes->alertType($alert->alert_type_identifier);

        if (!$alertType instanceof ProviderPage) {
            $this->providerPageTranslationKey = null;
            $this->providerPageUrl = null;

            return;
        }

        $this->providerPageTranslationKey = $alertType->providerPageTranslationKey();
        $this->providerPageUrl = $alertType->providerPageUrl($alert->subject);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-provider-page-link');
    }

    public function shouldRender(): bool
    {
        return $this->providerPageUrl !== null;
    }
}
