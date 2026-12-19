<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Maarheeze\Compass\Collections\IssueAssigneeCollection;
use Maarheeze\Compass\Collections\IssueCollection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Database\Factories\IssueFactory;
use Maarheeze\Compass\Models\Builders\IssueBuilder;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

/**
 * @property ?string $author_login
 * @property CarbonImmutable $collected_at
 * @property CarbonImmutable $created_at
 * @property string $external_id
 * @property string $external_reference
 * @property Uuid $id
 * @property CarbonImmutable $opened_at
 * @property ?IssuePriority $priority
 * @property ?Uuid $repository_id
 * @property string $repository_lookup_key
 * @property Uuid $run_id
 * @property string $source
 * @property ?string $source_url
 * @property string $title
 * @property ?IssueType $type
 * @property CarbonImmutable $updated_at
 *
 * @property-read IssueAssigneeCollection $assignees
 * @property-read ?Repository $repository
 */
class Issue extends Model
{
    /** @use HasBuilder<IssueBuilder> */
    use HasBuilder;
    /** @use HasCollection<IssueCollection> */
    use HasCollection;
    /** @use HasFactory<IssueFactory> */
    use HasFactory;
    use HasUuidAsId;

    protected static string $builder = IssueBuilder::class;
    protected static string $collectionClass = IssueCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'author_login',
            'collected_at',
            'external_id',
            'external_reference',
            'opened_at',
            'priority',
            'repository_id',
            'repository_lookup_key',
            'run_id',
            'source',
            'source_url',
            'title',
            'type',
        ];
    }

    public function getTable(): string
    {
        return 'compass_issues';
    }

    /**
     * @return HasMany<IssueAssignee, $this>
     */
    public function assignees(): HasMany
    {
        return $this->hasMany(IssueAssignee::class);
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
            'collected_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'opened_at' => 'immutable_datetime',
            'priority' => IssuePriority::class,
            'repository_id' => UuidCast::class,
            'run_id' => UuidCast::class,
            'type' => IssueType::class,
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): IssueFactory
    {
        return IssueFactory::new();
    }
}
