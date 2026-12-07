<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;

use function fake;

/**
 * @extends Factory<ServerMonitor>
 */
class ServerMonitorFactory extends Factory
{
    /** @var class-string<ServerMonitor> */
    protected $model = ServerMonitor::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'external_id' => fake()->unique()->numerify('#######'),
            'type' => fake()->randomElement(ServerMonitorType::cases()),
            'operator' => fake()->randomElement(ServerMonitorOperator::cases()),
            'threshold' => fake()->randomFloat(2, 0, 100),
            'state' => fake()->randomElement(ServerMonitorState::cases()),
            'state_changed_at' => fake()->optional()->dateTime(),
        ];
    }
}
