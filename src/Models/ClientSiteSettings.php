<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\ClientSiteSettingsCollection;
use Maarheeze\Compass\Database\Factories\ClientSiteSettingsFactory;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property ?string $path
 * @property Uuid $site_id
 * @property string $source
 * @property CarbonImmutable $updated_at
 *
 * @property-read Site $site
 */
class ClientSiteSettings extends Model
{
    /** @use HasCollection<ClientSiteSettingsCollection> */
    use HasCollection;
    /** @use HasFactory<ClientSiteSettingsFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $collectionClass = ClientSiteSettingsCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'path',
            'site_id',
            'source',
        ];
    }

    public function getTable(): string
    {
        return 'compass_client_site_settings';
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'site_id' => UuidCast::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): ClientSiteSettingsFactory
    {
        return ClientSiteSettingsFactory::new();
    }
}
