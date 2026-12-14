<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\IssueCollection;
use Maarheeze\Compass\Collections\PullRequestCollection;
use Maarheeze\Compass\Collections\RepositoryCollection;
use Maarheeze\Compass\Collections\RunResultCollection;
use Maarheeze\Compass\Collections\SecurityAlertCollection;
use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Collector\Repositories\RepositoryVisibility;
use Maarheeze\Compass\Database\Factories\RepositoryFactory;
use Maarheeze\Compass\Models\Builders\AlertBuilder;
use Maarheeze\Compass\Models\Builders\RepositoryBuilder;
use Maarheeze\Compass\Models\Concerns\HasAlerts;
use Maarheeze\Compass\Models\Concerns\HasMissingState;
use Maarheeze\Compass\Models\Concerns\HasRunResults;
use Maarheeze\Uuid\Laravel\Model\Casts\UuidCast;
use Maarheeze\Uuid\Laravel\Model\Concerns\HasUuidAsId;
use Maarheeze\Uuid\Uuid;

use function sprintf;

/**
 * @property CarbonImmutable $collected_at
 * @property ?string $composer_json_version
 * @property ?string $composer_lock_version
 * @property CarbonImmutable $created_at
 * @property string $default_branch
 * @property ?CarbonImmutable $dependabot_security_updates_collected_at
 * @property ?DependabotSecurityUpdatesState $dependabot_security_updates_state
 * @property ?string $dependabot_yml_version
 * @property string $external_id
 * @property string $full_name
 * @property Uuid $id
 * @property CarbonImmutable $last_commit_committed_at
 * @property string $last_commit_sha
 * @property ?CarbonImmutable $missing_at
 * @property ?CarbonImmutable $missing_ignored_at
 * @property string $name
 * @property ?string $package_json_version
 * @property ?string $package_lock_version
 * @property Uuid $run_id
 * @property string $source
 * @property ?string $source_url
 * @property CarbonImmutable $updated_at
 * @property RepositoryVisibility $visibility
 *
 * @property-read AlertCheckCollection $alertChecks
 * @property-read AlertCollection $alerts
 * @property-read ?ComposerJson $composerJson
 * @property-read ?ComposerLock $composerLock
 * @property-read ?DependabotYml $dependabotYml
 * @property-read IssueCollection $issues
 * @property-read int $issues_count
 * @property-read ?PackageJson $packageJson
 * @property-read ?PackageLock $packageLock
 * @property-read PullRequestCollection $pullRequests
 * @property-read int $pull_requests_count
 * @property-read RunResultCollection $runResults
 * @property-read SecurityAlertCollection $securityAlerts
 * @property-read SiteCollection $sites
 */
class Repository extends Model implements AlertSubject
{
    use HasAlerts;
    /** @use HasBuilder<RepositoryBuilder> */
    use HasBuilder;
    /** @use HasCollection<RepositoryCollection> */
    use HasCollection;
    /** @use HasFactory<RepositoryFactory> */
    use HasFactory;
    use HasMissingState;
    use HasRunResults;
    use HasUuidAsId;

    protected static string $builder = RepositoryBuilder::class;
    protected static string $collectionClass = RepositoryCollection::class;

    /**
     * @return list<string>
     */
    public function getFillable(): array
    {
        return [
            'collected_at',
            'composer_json_version',
            'composer_lock_version',
            'default_branch',
            'dependabot_yml_version',
            'external_id',
            'full_name',
            'last_commit_committed_at',
            'last_commit_sha',
            'missing_at',
            'missing_ignored_at',
            'name',
            'package_json_version',
            'package_lock_version',
            'run_id',
            'source',
            'source_url',
            'visibility',
        ];
    }

    /**
     * @return HasOne<ComposerJson, $this>
     */
    public function composerJson(): HasOne
    {
        return $this->hasOne(ComposerJson::class);
    }

    /**
     * @return HasOne<ComposerLock, $this>
     */
    public function composerLock(): HasOne
    {
        return $this->hasOne(ComposerLock::class);
    }

    /**
     * @return HasOne<DependabotYml, $this>
     */
    public function dependabotYml(): HasOne
    {
        return $this->hasOne(DependabotYml::class);
    }

    /**
     * @return HasMany<Issue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class)->chaperone();
    }

    /**
     * @return HasOne<PackageJson, $this>
     */
    public function packageJson(): HasOne
    {
        return $this->hasOne(PackageJson::class);
    }

    /**
     * @return HasOne<PackageLock, $this>
     */
    public function packageLock(): HasOne
    {
        return $this->hasOne(PackageLock::class);
    }

    /**
     * @return HasMany<PullRequest, $this>
     */
    public function pullRequests(): HasMany
    {
        return $this->hasMany(PullRequest::class)->chaperone();
    }

    /**
     * @return HasMany<SecurityAlert, $this>
     */
    public function securityAlerts(): HasMany
    {
        return $this->hasMany(SecurityAlert::class);
    }

    /**
     * @return HasMany<Site, $this>
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class, 'repository_url', 'source_url');
    }

    public function getTable(): string
    {
        return 'compass_repositories';
    }

    public function alertsIncludingChildren(): AlertBuilder
    {
        return Alert::query()->ofRepository($this);
    }

    public function compareUrl(string $baseCommitHash): ?string
    {
        if ($this->source_url === null) {
            return null;
        }

        return sprintf('%s/compare/%s...%s', $this->source_url, $baseCommitHash, $this->default_branch);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collected_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'dependabot_security_updates_collected_at' => 'immutable_datetime',
            'dependabot_security_updates_state' => DependabotSecurityUpdatesState::class,
            'last_commit_committed_at' => 'immutable_datetime',
            'missing_at' => 'immutable_datetime',
            'missing_ignored_at' => 'immutable_datetime',
            'run_id' => UuidCast::class,
            'updated_at' => 'immutable_datetime',
            'visibility' => RepositoryVisibility::class,
        ];
    }

    protected static function newFactory(): RepositoryFactory
    {
        return RepositoryFactory::new();
    }
}
