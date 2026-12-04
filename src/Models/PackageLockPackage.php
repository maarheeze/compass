<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Collector\DependencyType;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Database\Factories\PackageLockPackageFactory;
use Maarheeze\Compass\Models\Builders\PackageLockPackageBuilder;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property string $name
 * @property Uuid $package_lock_id
 * @property PackageSection $section
 * @property CarbonImmutable $updated_at
 * @property string $version
 *
 * @property-read PackageLock $packageLock
 */
class PackageLockPackage extends Model
{
    /** @use HasBuilder<PackageLockPackageBuilder> */
    use HasBuilder;
    /** @use HasCollection<PackageLockPackageCollection> */
    use HasCollection;
    /** @use HasFactory<PackageLockPackageFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = PackageLockPackageBuilder::class;
    protected static string $collectionClass = PackageLockPackageCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'name',
            'package_lock_id',
            'section',
            'version',
        ];
    }

    public function getTable(): string
    {
        return 'compass_package_lock_packages';
    }

    /**
     * @return BelongsTo<PackageLock, $this>
     */
    public function packageLock(): BelongsTo
    {
        return $this->belongsTo(PackageLock::class);
    }

    public function dependencyType(): DependencyType
    {
        $packageJson = $this->packageLock->repository->packageJson;

        if ($packageJson === null || !$packageJson->packages->contains('name', $this->name)) {
            return DependencyType::TRANSITIVE;
        }

        return DependencyType::DIRECT;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'package_lock_id' => UuidCast::class,
            'section' => PackageSection::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): PackageLockPackageFactory
    {
        return PackageLockPackageFactory::new();
    }
}
