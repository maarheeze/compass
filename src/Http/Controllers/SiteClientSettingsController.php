<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsService;
use Maarheeze\Compass\Http\Requests\UpdateSiteClientSettingsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Webmozart\Assert\Assert;

readonly class SiteClientSettingsController
{
    public function __construct(
        private Redirector $redirector,
        private SiteClientSettingsService $siteClientSettingsService,
        private ViewFactory $view,
    ) {
    }

    public function edit(Site $site, Request $request): View
    {
        $siteClientSettings = $site->clientSettings()->firstOrNew();
        $check = Assert::string($request->old('check', $siteClientSettings->check->value));

        return $this->view->make('compass::sites.client-settings.edit', [
            'check' => SiteClientSettingsCheck::from($check),
            'key' => $request->old('key', $siteClientSettings->key),
            'path' => $request->old('path', $siteClientSettings->path),
            'site' => $site,
        ]);
    }

    public function update(
        Site $site,
        UpdateSiteClientSettingsRequest $updateSiteClientSettingsRequest,
    ): RedirectResponse {
        $this->siteClientSettingsService->update(
            $site,
            SiteClientSettingsCheck::from(Assert::string($updateSiteClientSettingsRequest->validated('check'))),
            Assert::nullOrString($updateSiteClientSettingsRequest->validated('path')),
            Assert::nullOrString($updateSiteClientSettingsRequest->validated('key')),
        );

        return $this->redirector->route(RouteName::SITE, $site);
    }
}
