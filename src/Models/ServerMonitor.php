<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Database\Factories\ServerMonitorFactory;
use Maarheeze\Compass\Models\Builders\ServerMonitorBuilder;
use Maarheeze\Compass\Models\Concerns\HasAlerts;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property CarbonImmutable $created_at
 * @property string $external_id
 * @property Uuid $id
 * @property ServerMonitorOperator $operator
 * @property Uuid $server_id
 * @property ServerMonitorState $state
 * @property float $threshold
 * @property ServerMonitorType $type
 * @property CarbonImmutable $updated_at
 *
 * @property-read AlertCheckCollection $alertChecks
 * @property-read AlertCollection $alerts
 * @property-read Server $server
 */
class ServerMonitor extends Model implements AlertSubject
{
    use HasAlerts;
    /** @use HasBuilder<ServerMonitorBuilder> */
    use HasBuilder;
    /** @use HasCollection<ServerMonitorCollection> */
    use HasCollection;
    /** @use HasFactory<ServerMonitorFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = ServerMonitorBuilder::class;
    protected static string $collectionClass = ServerMonitorCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'external_id',
            'operator',
            'server_id',
            'state',
            'threshold',
            'type',
        ];
    }

    public function getTable(): string
    {
        return 'compass_server_monitors';
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'operator' => ServerMonitorOperator::class,
            'server_id' => UuidCast::class,
            'state' => ServerMonitorState::class,
            'threshold' => 'float',
            'type' => ServerMonitorType::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): ServerMonitorFactory
    {
        return ServerMonitorFactory::new();
    }
}
