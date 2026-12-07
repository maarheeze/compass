<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\Components\ServerRow;

test('render renders the server row view', function (): void {
    $server = Server::factory()->create();

    $serverRow = $this->application()->make(ServerRow::class, ['server' => $server]);

    expect($serverRow->render()->name())
        ->toBe('compass::components.server-row');
});

test('url is the compass page of the server', function (): void {
    $server = Server::factory()->create();

    $serverRow = $this->application()->make(ServerRow::class, ['server' => $server]);

    expect($serverRow->url)
        ->toBe(route(RouteName::SERVER, $server));
});
