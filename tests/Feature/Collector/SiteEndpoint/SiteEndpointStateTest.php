<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteEndpoint\SiteEndpointState;

test('is a failure while the endpoint is down', function (SiteEndpointState $siteEndpointState, bool $isFailure): void {
    expect($siteEndpointState->isFailure())
        ->toBe($isFailure);
})->with([
    'down' => [SiteEndpointState::DOWN, true],
    'down not alerted' => [SiteEndpointState::DOWN_NOT_ALERTED, true],
    'maintenance' => [SiteEndpointState::MAINTENANCE, false],
    'up' => [SiteEndpointState::UP, false],
]);
