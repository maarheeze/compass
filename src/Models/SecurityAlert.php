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
use Maarheeze\Compass\Collections\SecurityAlertCollection;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\Database\Factories\SecurityAlertFactory;
use Maarheeze\Compass\Models\Builders\SecurityAlertBuilder;
use Maarheeze\Compass\Models\Concerns\HasAlerts;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property ?CarbonImmutable $closed_at
 * @property CarbonImmutable $collected_at
 * @property CarbonImmutable $created_at
 * @property string $ecosystem
 * @property string $external_reference
 * @property Uuid $id
 * @property CarbonImmutable $opened_at
 * @property string $package_name
 * @property ?Uuid $repository_id
 * @property string $repository_lookup_key
 * @property Uuid $run_id
 * @property SecurityAlertSeverity $severity
 * @property string $source
 * @property string $source_url
 * @property string $summary
 * @property CarbonImmutable $updated_at
 *
 * @property-read AlertCheckCollection $alertChecks
 * @property-read AlertCollection $alerts
 * @property-read ?Repository $repository
 */
class SecurityAlert extends Model implements AlertSubject
{
    use HasAlerts;
    /** @use HasBuilder<SecurityAlertBuilder> */
    use HasBuilder;
    /** @use HasCollection<SecurityAlertCollection> */
    use HasCollection;
    /** @use HasFactory<SecurityAlertFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = SecurityAlertBuilder::class;
    protected static string $collectionClass = SecurityAlertCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'closed_at',
            'collected_at',
            'ecosystem',
            'external_reference',
            'opened_at',
            'package_name',
            'repository_id',
            'repository_lookup_key',
            'run_id',
            'severity',
            'source',
            'source_url',
            'summary',
        ];
    }

    public function getTable(): string
    {
        return 'compass_security_alerts';
    }

    /**
     * @return BelongsTo<Repository, $this>
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'closed_at' => 'immutable_datetime',
            'collected_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'opened_at' => 'immutable_datetime',
            'repository_id' => UuidCast::class,
            'run_id' => UuidCast::class,
            'severity' => SecurityAlertSeverity::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): SecurityAlertFactory
    {
        return SecurityAlertFactory::new();
    }
}
