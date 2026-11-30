<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\AlertProviderPageLink;

test('provider page url is the page of the alert type at the provider', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $alert = Alert::factory()
        ->dependabotUpdateFailed()
        ->for($repository, 'subject')
        ->create();

    $alertProviderPageLink = $this->application()->make(AlertProviderPageLink::class, ['alert' => $alert]);

    expect($alertProviderPageLink->providerPageUrl)
        ->toBe(sprintf('%s/network/updates', $repository->source_url));
});

test('provider page translation key names the page of the alert type', function (): void {
    $alert = Alert::factory()
        ->dependabotUpdateFailed()
        ->create();

    $alertProviderPageLink = $this->application()->make(AlertProviderPageLink::class, ['alert' => $alert]);

    expect($alertProviderPageLink->providerPageTranslationKey)
        ->toBe('compass::alert-type.dependabot-update-failed-provider-page');
});

test('should render is false for an alert type without a page at the provider', function (): void {
    $alert = Alert::factory()
        ->repositoryMissing()
        ->create();

    $alertProviderPageLink = $this->application()->make(AlertProviderPageLink::class, ['alert' => $alert]);

    expect($alertProviderPageLink->shouldRender())
        ->toBeFalse();
});

test('render renders the provider page link view', function (): void {
    $alert = Alert::factory()
        ->dependabotUpdateFailed()
        ->create();

    $alertProviderPageLink = $this->application()->make(AlertProviderPageLink::class, ['alert' => $alert]);

    expect($alertProviderPageLink->render()->name())
        ->toBe('compass::components.alert-provider-page-link');
});
