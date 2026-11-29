<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Models\ClientSiteSettings;
use Maarheeze\Compass\Models\Site;

use function fake;
use function sprintf;

/**
 * @extends Factory<ClientSiteSettings>
 */
class ClientSiteSettingsFactory extends Factory
{
    /** @var class-string<ClientSiteSettings> */
    protected $model = ClientSiteSettings::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'source' => fake()->slug(),
            'path' => fake()->optional()->passthrough(sprintf('/%s', fake()->slug())),
        ];
    }
}
