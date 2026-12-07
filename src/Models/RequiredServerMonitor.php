<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\RequiredServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Database\Factories\RequiredServerMonitorFactory;
use Maarheeze\Compass\Models\Builders\RequiredServerMonitorBuilder;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property ServerMonitorOperator $operator
 * @property Uuid $server_id
 * @property float $threshold
 * @property ServerMonitorType $type
 * @property CarbonImmutable $updated_at
 *
 * @property-read Server $server
 */
class RequiredServerMonitor extends Model
{
    /** @use HasBuilder<RequiredServerMonitorBuilder> */
    use HasBuilder;
    /** @use HasCollection<RequiredServerMonitorCollection> */
    use HasCollection;
    /** @use HasFactory<RequiredServerMonitorFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = RequiredServerMonitorBuilder::class;
    protected static string $collectionClass = RequiredServerMonitorCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'operator',
            'server_id',
            'threshold',
            'type',
        ];
    }

    public function getTable(): string
    {
        return 'compass_required_server_monitors';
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
            'threshold' => 'float',
            'type' => ServerMonitorType::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): RequiredServerMonitorFactory
    {
        return RequiredServerMonitorFactory::new();
    }
}
