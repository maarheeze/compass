<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Database\Factories\PackageJsonPackageFactory;
use Maarheeze\Compass\Models\Builders\PackageJsonPackageBuilder;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property Uuid $package_json_id
 * @property string $constraint
 * @property CarbonImmutable $created_at
 * @property Uuid $id
 * @property string $name
 * @property PackageSection $section
 * @property CarbonImmutable $updated_at
 *
 * @property-read PackageJson $packageJson
 */
class PackageJsonPackage extends Model
{
    /** @use HasBuilder<PackageJsonPackageBuilder> */
    use HasBuilder;
    /** @use HasCollection<PackageJsonPackageCollection> */
    use HasCollection;
    /** @use HasFactory<PackageJsonPackageFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = PackageJsonPackageBuilder::class;
    protected static string $collectionClass = PackageJsonPackageCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'package_json_id',
            'constraint',
            'name',
            'section',
        ];
    }

    public function getTable(): string
    {
        return 'compass_package_json_packages';
    }

    /**
     * @return BelongsTo<PackageJson, $this>
     */
    public function packageJson(): BelongsTo
    {
        return $this->belongsTo(PackageJson::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'package_json_id' => UuidCast::class,
            'created_at' => 'immutable_datetime',
            'section' => PackageSection::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): PackageJsonPackageFactory
    {
        return PackageJsonPackageFactory::new();
    }
}
