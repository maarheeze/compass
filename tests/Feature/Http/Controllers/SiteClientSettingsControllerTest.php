<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('edit contains the path of the client settings of the site and source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $siteClientSettings = SiteClientSettings::factory()->create([
        'source' => $source,
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [$siteClientSettings->site, $source]));

    $response->assertViewHas('path', $siteClientSettings->path);
});

test('edit contains no path for a site without client settings for the source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [Site::factory()->create(), $source]));

    $response->assertViewHas('path', null);
});

test('update creates the client settings of the site and source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $site = Site::factory()->create();
    $path = sprintf('/%s', fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$site, $source]), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => $path,
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'site_id' => $site->id,
        'source' => $source,
        'path' => $path,
    ]);
});

test('update changes the path of existing client settings', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $siteClientSettings = SiteClientSettings::factory()->create(['source' => $source]);
    $path = sprintf('/%s', fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$siteClientSettings->site, $source]), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => $path,
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'path' => $path,
    ]);
});

test('update clears the path when left empty', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $siteClientSettings = SiteClientSettings::factory()->create([
        'source' => $source,
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$siteClientSettings->site, $source]), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'path' => null,
    ]);
});

test('update sends the user back to the site', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$site, $source]), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
    ]);

    $response->assertRedirect(route(RouteName::SITE, $site));
});

test('update refuses a path that does not start with a slash', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [Site::factory()->create(), $source]),
        [
            'check' => SiteClientSettingsCheck::AUTOMATIC->value,
            'path' => fake()->slug(),
        ],
    );

    $response->assertSessionHasErrors('path');
});

test('edit contains the check of the client settings of the site and source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $siteClientSettings = SiteClientSettings::factory()->create([
        'source' => $source,
        'check' => SiteClientSettingsCheck::DISABLED,
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [$siteClientSettings->site, $source]));

    $response->assertViewHas('check', SiteClientSettingsCheck::DISABLED);
});

test('edit contains the automatic check for a site without client settings for the source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [Site::factory()->create(), $source]));

    $response->assertViewHas('check', SiteClientSettingsCheck::AUTOMATIC);
});

test('update changes the check of existing client settings', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $siteClientSettings = SiteClientSettings::factory()->create([
        'source' => $source,
        'check' => SiteClientSettingsCheck::AUTOMATIC,
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$siteClientSettings->site, $source]), [
        'check' => SiteClientSettingsCheck::DISABLED->value,
        'path' => '',
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'check' => SiteClientSettingsCheck::DISABLED,
    ]);
});

test('update refuses an unknown check', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [Site::factory()->create(), $source]),
        [
            'check' => fake()->slug(),
            'path' => '',
        ],
    );

    $response->assertSessionHasErrors('check');
});
