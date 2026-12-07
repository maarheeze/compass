<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Webmozart\Assert\Assert;

test('index contains the servers', function (): void {
    $server = Server::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVERS));

    $response->assertViewHas('servers', static function (LengthAwarePaginator $viewServers) use ($server): bool {
        return Assert::isInstanceOf($viewServers->sole(), Server::class)->is($server);
    });
});

test('show contains the server', function (): void {
    $server = Server::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $server));

    $response->assertViewHas('server', static function (Server $viewServer) use ($server): bool {
        return $viewServer->is($server);
    });
});

test('show contains only the sites on the server', function (): void {
    $site = Site::factory()->create();
    Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SERVER, $site->server));

    $response->assertViewHas('sites', static function (SiteCollection $viewSites) use ($site): bool {
        return Assert::isInstanceOf($viewSites->sole(), Site::class)->is($site);
    });
});
