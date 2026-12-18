<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\Components\ServerTabs;

test('render renders the server tabs view', function (): void {
    $serverTabs = $this->application()->make(ServerTabs::class, ['server' => Server::factory()->create()]);

    expect($serverTabs->render()->name())
        ->toBe('compass::components.server-tabs');
});
