<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\ClientSiteSettings;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('edit contains the path of the client settings of the site and source', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $clientSiteSettings = ClientSiteSettings::factory()->create([
        'source' => $source,
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [$clientSiteSettings->site, $source]));

    $response->assertViewHas('path', $clientSiteSettings->path);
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

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$site, $source]), ['path' => $path]);

    $this->assertDatabaseHas(ClientSiteSettings::class, [
        'site_id' => $site->id,
        'source' => $source,
        'path' => $path,
    ]);
});

test('update changes the path of existing client settings', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $clientSiteSettings = ClientSiteSettings::factory()->create(['source' => $source]);
    $path = sprintf('/%s', fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$clientSiteSettings->site, $source]), ['path' => $path]);

    $this->assertDatabaseHas(ClientSiteSettings::class, [
        'id' => $clientSiteSettings->id,
        'path' => $path,
    ]);
});

test('update clears the path when left empty', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $clientSiteSettings = ClientSiteSettings::factory()->create([
        'source' => $source,
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$clientSiteSettings->site, $source]), ['path' => '']);

    $this->assertDatabaseHas(ClientSiteSettings::class, [
        'id' => $clientSiteSettings->id,
        'path' => null,
    ]);
});

test('update sends the user back to the site', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$site, $source]), ['path' => '']);

    $response->assertRedirect(route(RouteName::SITE, $site));
});

test('update refuses a path that does not start with a slash', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [$source => ['driver' => 'compass-client', 'path' => '/_compass']]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [Site::factory()->create(), $source]),
        ['path' => fake()->slug()],
    );

    $response->assertSessionHasErrors('path');
});
