<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Http\Requests\UpdateSiteClientSettingsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Webmozart\Assert\Assert;

readonly class SiteClientSettingsController
{
    public function __construct(
        private Redirector $redirector,
        private ViewFactory $view,
    ) {
    }

    public function edit(Site $site, string $clientSource, Request $request): View
    {
        $siteClientSettings = $site
            ->clientSettings()
            ->firstOrNew(['source' => $clientSource]);

        $check = Assert::string($request->old('check', $siteClientSettings->check->value));

        return $this->view->make('compass::sites.client-settings.edit', [
            'check' => SiteClientSettingsCheck::from($check),
            'path' => $request->old('path', $siteClientSettings->path),
            'site' => $site,
            'source' => $clientSource,
        ]);
    }

    public function update(
        Site $site,
        string $clientSource,
        UpdateSiteClientSettingsRequest $updateSiteClientSettingsRequest,
    ): RedirectResponse {
        SiteClientSettings::query()->updateOrCreate(
            ['site_id' => $site->id, 'source' => $clientSource],
            $updateSiteClientSettingsRequest->validated(),
        );

        return $this->redirector->route(RouteName::SITE, $site);
    }
}
