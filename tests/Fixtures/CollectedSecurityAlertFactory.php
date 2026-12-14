<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Tests\Fixtures;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\SecurityAlerts\CollectedSecurityAlert;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Webmozart\Assert\Assert;

use function fake;
use function sprintf;

class CollectedSecurityAlertFactory
{
    public static function make(): CollectedSecurityAlert
    {
        $repositoryLookupKey = sprintf('%s/%s', fake()->slug(), fake()->slug());

        return new CollectedSecurityAlert(
            $repositoryLookupKey,
            sprintf('%s#%d', $repositoryLookupKey, fake()->unique()->numberBetween(1, 9999)),
            Assert::isInstanceOf(
                fake()->randomElement(SecurityAlertSeverity::cases()),
                SecurityAlertSeverity::class,
            ),
            sprintf('%s/%s', fake()->slug(), fake()->slug()),
            Assert::string(fake()->randomElement(['composer', 'npm'])),
            fake()->sentence(),
            fake()->url(),
            CarbonImmutable::parse(fake()->iso8601()),
        );
    }
}
