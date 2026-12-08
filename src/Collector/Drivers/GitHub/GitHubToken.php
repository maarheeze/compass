<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Maarheeze\Compass\Collector\RequestBudgetExhausted;

interface GitHubToken
{
    /**
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function token(): string;
}
