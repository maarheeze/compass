<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Maarheeze\Compass\Collections\PackageLockCollection;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Database\Factories\PackageLockFactory;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property Uuid $repository_id
 * @property CarbonImmutable $updated_at
 * @property string $version
 *
 * @property-read PackageLockPackageCollection $packages
 * @property-read Repository $repository
 */
class PackageLock extends Model
{
    /** @use HasCollection<PackageLockCollection> */
    use HasCollection;
    /** @use HasFactory<PackageLockFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $collectionClass = PackageLockCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'repository_id',
            'version',
        ];
    }

    public function getTable(): string
    {
        return 'compass_package_locks';
    }

    /**
     * @return HasMany<PackageLockPackage, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(PackageLockPackage::class);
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
            'created_at' => 'immutable_datetime',
            'repository_id' => UuidCast::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): PackageLockFactory
    {
        return PackageLockFactory::new();
    }
}
