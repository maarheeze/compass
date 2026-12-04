<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\ComposerLockPackageCollection;
use Maarheeze\Compass\Collector\DependencyType;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Database\Factories\ComposerLockPackageFactory;
use Maarheeze\Compass\Models\Builders\ComposerLockPackageBuilder;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property Uuid $composer_lock_id
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property string $name
 * @property PackageSection $section
 * @property CarbonImmutable $updated_at
 * @property string $version
 *
 * @property-read ComposerLock $composerLock
 */
class ComposerLockPackage extends Model
{
    /** @use HasBuilder<ComposerLockPackageBuilder> */
    use HasBuilder;
    /** @use HasCollection<ComposerLockPackageCollection> */
    use HasCollection;
    /** @use HasFactory<ComposerLockPackageFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = ComposerLockPackageBuilder::class;
    protected static string $collectionClass = ComposerLockPackageCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'composer_lock_id',
            'name',
            'section',
            'version',
        ];
    }

    public function getTable(): string
    {
        return 'compass_composer_lock_packages';
    }

    /**
     * @return BelongsTo<ComposerLock, $this>
     */
    public function composerLock(): BelongsTo
    {
        return $this->belongsTo(ComposerLock::class);
    }

    public function dependencyType(): DependencyType
    {
        $composerJson = $this->composerLock->repository->composerJson;

        if ($composerJson === null || !$composerJson->packages->contains('name', $this->name)) {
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
            'composer_lock_id' => UuidCast::class,
            'created_at' => 'immutable_datetime',
            'section' => PackageSection::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): ComposerLockPackageFactory
    {
        return ComposerLockPackageFactory::new();
    }
}
