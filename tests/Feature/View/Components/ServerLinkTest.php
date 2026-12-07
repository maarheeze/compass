<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\Components\ServerLink;

test('render renders the server link view', function (): void {
    $server = Server::factory()->create();

    $serverLink = $this->application()->make(ServerLink::class, ['server' => $server]);

    expect($serverLink->render()->name())
        ->toBe('compass::components.server-link');
});

test('url is the compass page of the server', function (): void {
    $server = Server::factory()->create();

    $serverLink = $this->application()->make(ServerLink::class, ['server' => $server]);

    expect($serverLink->url)
        ->toBe(route(RouteName::SERVER, $server));
});
