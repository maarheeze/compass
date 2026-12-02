<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;

class SiteClientSettingsForm extends Component
{
    public readonly string $cancelUrl;

    /** @var list<SiteClientSettingsCheck> */
    public readonly array $checks;
    public readonly string $updateUrl;

    public function __construct(
        Site $site,
        public readonly ?string $path,
        public readonly SiteClientSettingsCheck $check,
        public readonly ?string $key,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->cancelUrl = $urlGenerator->route(RouteName::SITE->value, $site);
        $this->checks = SiteClientSettingsCheck::cases();
        $this->updateUrl = $urlGenerator->route(RouteName::SITE_CLIENT_SETTINGS_UPDATE->value, $site);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.site-client-settings-form');
    }
}
