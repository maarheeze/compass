<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\SiteClientSettingsCollection;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Database\Factories\SiteClientSettingsFactory;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property SiteClientSettingsCheck $check
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property ?string $key
 * @property ?string $path
 * @property Uuid $site_id
 * @property CarbonImmutable $updated_at
 *
 * @property-read Site $site
 */
class SiteClientSettings extends Model
{
    /** @use HasCollection<SiteClientSettingsCollection> */
    use HasCollection;
    /** @use HasFactory<SiteClientSettingsFactory> */
    use HasFactory;
    use HasUuidAsId;

    /** @var array<string, string> */
    // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- Model declares it untyped
    protected $attributes = [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
    ];
    protected static string $collectionClass = SiteClientSettingsCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'check',
            'key',
            'path',
            'site_id',
        ];
    }

    public function getTable(): string
    {
        return 'compass_site_client_settings';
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
            'check' => SiteClientSettingsCheck::class,
            'created_at' => 'immutable_datetime',
            'site_id' => UuidCast::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): SiteClientSettingsFactory
    {
        return SiteClientSettingsFactory::new();
    }
}
