<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;

use function fake;
use function sprintf;

/**
 * @extends Factory<SiteClientSettings>
 */
class SiteClientSettingsFactory extends Factory
{
    /** @var class-string<SiteClientSettings> */
    protected $model = SiteClientSettings::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'key' => fake()->optional()->sha1(),
            'path' => fake()->optional()->passthrough(sprintf('/%s', fake()->slug())),
            'check' => fake()->randomElement(SiteClientSettingsCheck::cases()),
        ];
    }
}
