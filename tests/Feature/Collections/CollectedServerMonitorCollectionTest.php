<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\CollectedServerMonitor;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Webmozart\Assert\Assert;

test('external ids are the external ids of the server monitors', function (): void {
    $collectedServerMonitor = new CollectedServerMonitor(
        fake()->numerify('####'),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class),
        fake()->randomFloat(2, 0, 100),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorState::cases()), ServerMonitorState::class),
    );

    $collectedServerMonitorCollection = new CollectedServerMonitorCollection([$collectedServerMonitor]);
    $externalIds = $collectedServerMonitorCollection->externalIds();

    expect($externalIds->all())
        ->toBe([$collectedServerMonitor->externalId]);
});
