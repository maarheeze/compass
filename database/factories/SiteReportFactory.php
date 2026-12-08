<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;

use function fake;

/**
 * @extends Factory<SiteReport>
 */
class SiteReportFactory extends Factory
{
    /** @var class-string<SiteReport> */
    protected $model = SiteReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'status' => fake()->randomElement(SiteReportStatus::cases()),
            'app_debug' => fake()->optional()->boolean(),
            'app_env' => fake()->optional()->word(),
            'app_name' => fake()->optional()->company(),
            'maintenance_mode' => fake()->optional()->boolean(),
            'scheduler_last_ran_at' => fake()->optional()->dateTime(),
            'scheduler_grace_minutes' => fake()->optional()->numberBetween(1, 60),
            'scheduler_reported' => fake()->boolean(),
            'queue_driver' => fake()->optional()->randomElement(['sync', 'database', 'redis']),
            'critical_last_logged_at' => fake()->optional()->dateTime(),
            'warning_last_logged_at' => fake()->optional()->dateTime(),
            'notice_last_logged_at' => fake()->optional()->dateTime(),
            'collected_at' => fake()->dateTime(),
        ];
    }
}
