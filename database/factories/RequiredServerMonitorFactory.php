<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\Server;

use function fake;

/**
 * @extends Factory<RequiredServerMonitor>
 */
class RequiredServerMonitorFactory extends Factory
{
    /** @var class-string<RequiredServerMonitor> */
    protected $model = RequiredServerMonitor::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'type' => fake()->randomElement(ServerMonitorType::cases()),
            'operator' => fake()->randomElement(ServerMonitorOperator::cases()),
            'threshold' => fake()->randomFloat(2, 0, 100),
        ];
    }
}
