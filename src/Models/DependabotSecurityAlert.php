<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Maarheeze\Compass\Collections\DependabotSecurityAlertCollection;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\DependabotSecurityAlertSeverity;
use Maarheeze\Compass\Database\Factories\DependabotSecurityAlertFactory;
use Maarheeze\Compass\Models\Builders\DependabotSecurityAlertBuilder;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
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
 * @property DependabotSecurityAlertSeverity $severity
 * @property string $source
 * @property string $source_url
 * @property string $summary
 * @property CarbonImmutable $updated_at
 */
class DependabotSecurityAlert extends Model
{
    /** @use HasBuilder<DependabotSecurityAlertBuilder> */
    use HasBuilder;
    /** @use HasCollection<DependabotSecurityAlertCollection> */
    use HasCollection;
    /** @use HasFactory<DependabotSecurityAlertFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = DependabotSecurityAlertBuilder::class;
    protected static string $collectionClass = DependabotSecurityAlertCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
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
        return 'compass_dependabot_security_alerts';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collected_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'opened_at' => 'immutable_datetime',
            'repository_id' => UuidCast::class,
            'run_id' => UuidCast::class,
            'severity' => DependabotSecurityAlertSeverity::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): DependabotSecurityAlertFactory
    {
        return DependabotSecurityAlertFactory::new();
    }
}
