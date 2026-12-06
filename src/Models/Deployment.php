<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\DeploymentCollection;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Database\Factories\DeploymentFactory;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property ?string $commit_hash
 * @property CarbonImmutable $created_at
 * @property ?CarbonImmutable $ended_at
 * @property Uuid $id
 * @property Uuid $site_id
 * @property CarbonImmutable $started_at
 * @property DeploymentStatus $status
 * @property CarbonImmutable $updated_at
 *
 * @property-read Site $site
 */
class Deployment extends Model
{
    /** @use HasCollection<DeploymentCollection> */
    use HasCollection;
    /** @use HasFactory<DeploymentFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $collectionClass = DeploymentCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'commit_hash',
            'ended_at',
            'site_id',
            'started_at',
            'status',
        ];
    }

    public function getTable(): string
    {
        return 'compass_deployments';
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function time(): CarbonImmutable
    {
        if ($this->ended_at !== null) {
            return $this->ended_at;
        }

        return $this->started_at;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'site_id' => UuidCast::class,
            'started_at' => 'immutable_datetime',
            'status' => DeploymentStatus::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): DeploymentFactory
    {
        return DeploymentFactory::new();
    }
}
