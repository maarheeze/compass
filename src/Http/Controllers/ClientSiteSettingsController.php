<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Http\Requests\UpdateClientSiteSettingsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\ClientSiteSettings;
use Maarheeze\Compass\Models\Site;

readonly class ClientSiteSettingsController
{
    public function __construct(
        private Redirector $redirector,
        private ViewFactory $view,
    ) {
    }

    public function edit(Site $site, string $clientSource, Request $request): View
    {
        $clientSiteSettings = $site
            ->clientSettings()
            ->where('source', $clientSource)
            ->first();

        return $this->view->make('compass::sites.client-settings.edit', [
            'path' => $request->old('path', $clientSiteSettings?->path),
            'site' => $site,
            'source' => $clientSource,
        ]);
    }

    public function update(
        Site $site,
        string $clientSource,
        UpdateClientSiteSettingsRequest $updateClientSiteSettingsRequest,
    ): RedirectResponse {
        ClientSiteSettings::query()->updateOrCreate(
            ['site_id' => $site->id, 'source' => $clientSource],
            $updateClientSiteSettingsRequest->validated(),
        );

        return $this->redirector->route(RouteName::SITE, $site);
    }
}
