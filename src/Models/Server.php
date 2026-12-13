<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\RequiredServerMonitorCollection;
use Maarheeze\Compass\Collections\ServerCollection;
use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Database\Factories\ServerFactory;
use Maarheeze\Compass\Models\Builders\AlertBuilder;
use Maarheeze\Compass\Models\Builders\ServerBuilder;
use Maarheeze\Compass\Models\Concerns\HasAlerts;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property CarbonImmutable $created_at
 * @property string $external_id
 * @property Uuid $id
 * @property ?string $ip_address
 * @property ?CarbonImmutable $monitors_collected_at
 * @property string $name
 * @property ?string $operating_system
 * @property string $source
 * @property CarbonImmutable $updated_at
 *
 * @property-read AlertCheckCollection $alertChecks
 * @property-read AlertCollection $alerts
 * @property-read ServerMonitorCollection $monitors
 * @property-read RequiredServerMonitorCollection $requiredMonitors
 * @property-read SiteCollection $sites
 * @property-read int $sites_count
 */
class Server extends Model implements AlertSubject
{
    use HasAlerts;
    /** @use HasBuilder<ServerBuilder> */
    use HasBuilder;
    /** @use HasCollection<ServerCollection> */
    use HasCollection;
    /** @use HasFactory<ServerFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = ServerBuilder::class;
    protected static string $collectionClass = ServerCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'external_id',
            'ip_address',
            'name',
            'operating_system',
            'source',
        ];
    }

    public function getTable(): string
    {
        return 'compass_servers';
    }

    /**
     * @return HasMany<ServerMonitor, $this>
     */
    public function monitors(): HasMany
    {
        return $this->hasMany(ServerMonitor::class);
    }

    /**
     * @return HasMany<RequiredServerMonitor, $this>
     */
    public function requiredMonitors(): HasMany
    {
        return $this->hasMany(RequiredServerMonitor::class);
    }

    /**
     * @return HasMany<Site, $this>
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function alertsIncludingChildren(): AlertBuilder
    {
        return Alert::query()->ofServer($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'monitors_collected_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): ServerFactory
    {
        return ServerFactory::new();
    }
}
