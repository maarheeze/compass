<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Models\Server;

readonly class ServerController
{
    public function __construct(
        private ItemsPerPage $itemsPerPage,
        private ViewFactory $view,
    ) {
    }

    public function index(): View
    {
        return $this->view->make('compass::servers.index', [
            'servers' => Server::query()->listedPage($this->itemsPerPage),
        ]);
    }

    public function show(Server $server): View
    {
        return $this->view->make('compass::servers.show', [
            'server' => $server,
            'sites' => $server->sites()->listed(),
        ]);
    }
}
