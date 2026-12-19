<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Analyser\Composer\RepositoryKind;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Collections\RepositoryCollection;
use Maarheeze\Compass\Collector\Composer\ComposerType;
use Maarheeze\Compass\Collector\Repositories\RepositoryVisibility;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\RepositoryFilter;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

use function sprintf;

/**
 * @extends Builder<Repository>
 */
class RepositoryBuilder extends Builder
{
    public function collected(): self
    {
        return $this->whereNull('missing_at');
    }

    public function composerJsonOutOfDate(): self
    {
        return $this->storedFileOutOfDate('composer_json_version', 'composerJson');
    }

    public function composerLockOutOfDate(): self
    {
        return $this->storedFileOutOfDate('composer_lock_version', 'composerLock');
    }

    public function dependabotYmlOutOfDate(): self
    {
        return $this->storedFileOutOfDate('dependabot_yml_version', 'dependabotYml');
    }

    public function kindFilterOptions(Translator $translator): FilterOptionCollection
    {
        $kindFilterOptions = new FilterOptionCollection();

        foreach (RepositoryKind::displayOrder() as $kind) {
            $repositoryCountOfKind = $this
                ->clone()
                ->ofKind($kind)
                ->count();
            $kindFilterOptions->push(new FilterOption(
                Assert::string($translator->get($kind->labelKey())),
                $repositoryCountOfKind,
                [RepositoryFilter::KIND_PARAMETER => $kind->value],
                null,
            ));
        }

        return $kindFilterOptions;
    }

    public function listed(): RepositoryCollection
    {
        return Assert::isInstanceOf($this->inListedOrder()->get(), RepositoryCollection::class);
    }

    /**
     * @return LengthAwarePaginator<int, Repository>
     */
    public function listedPage(ItemsPerPage $itemsPerPage): LengthAwarePaginator
    {
        return $this
            ->inListedOrder()
            ->paginate($itemsPerPage->value)
            ->withQueryString();
    }

    public function missing(): self
    {
        return $this
            ->whereNotNull('missing_at')
            ->whereNull('missing_ignored_at');
    }

    public function notCollected(): self
    {
        return $this->whereNotNull('missing_at');
    }

    public function notReturnedByRun(Uuid $runId): self
    {
        return $this->whereNot('run_id', $runId);
    }

    /**
     * @param Collection<int, string> $externalIds
     */
    public function ofExternalIds(Collection $externalIds): self
    {
        return $this->whereIn('external_id', $externalIds);
    }

    /**
     * @param Collection<int, string> $fullNames
     */
    public function ofFullNames(Collection $fullNames): self
    {
        return $this->whereIn('full_name', $fullNames);
    }

    public function ofKind(RepositoryKind $kind): self
    {
        $composerType = $kind->composerType();

        if ($composerType === null) {
            return $this->whereNot(static function (self $repositoryOfComposerTypeQuery): void {
                $repositoryOfComposerTypeQuery->ofComposerTypes(ComposerType::cases());
            });
        }

        return $this->ofComposerTypes([$composerType]);
    }

    public function ofPhpConstraint(string $phpConstraint): self
    {
        return $this
            ->whereNotNull('composer_json_version')
            ->whereRelation('composerJson', 'php_constraint', $phpConstraint);
    }

    public function ofSource(string $source): self
    {
        return $this->where('source', $source);
    }

    public function ofVisibility(RepositoryVisibility $visibility): self
    {
        return $this->where('visibility', $visibility);
    }

    public function packageJsonOutOfDate(): self
    {
        return $this->storedFileOutOfDate('package_json_version', 'packageJson');
    }

    public function packageLockOutOfDate(): self
    {
        return $this->storedFileOutOfDate('package_lock_version', 'packageLock');
    }

    public function phpConstraintFilterOptions(): FilterOptionCollection
    {
        $repositoryIdsWithComposerJson = $this
            ->clone()
            ->whereNotNull('composer_json_version')
            ->select('id');
        $phpConstraints = ComposerJson::query()
            ->whereIn('repository_id', $repositoryIdsWithComposerJson)
            ->whereNotNull('php_constraint')
            ->distinct()
            ->pluck('php_constraint');
        $phpConstraintFilterOptions = new FilterOptionCollection();

        foreach ($phpConstraints as $phpConstraint) {
            $knownPhpConstraint = Assert::string($phpConstraint);
            $repositoryCountOfPhpConstraint = $this
                ->clone()
                ->ofPhpConstraint($knownPhpConstraint)
                ->count();
            $phpConstraintFilterOptions->push(new FilterOption(
                $knownPhpConstraint,
                $repositoryCountOfPhpConstraint,
                [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => $knownPhpConstraint],
                null,
            ));
        }

        return $phpConstraintFilterOptions->sortedByLabelDescending();
    }

    public function returnedByRun(Uuid $runId): self
    {
        return $this->where('run_id', $runId);
    }

    public function visibilityFilterOptions(Translator $translator): FilterOptionCollection
    {
        $visibilityFilterOptions = new FilterOptionCollection();

        foreach (RepositoryVisibility::displayOrder() as $visibility) {
            $repositoryCountOfVisibility = $this
                ->clone()
                ->ofVisibility($visibility)
                ->count();
            $visibilityFilterOptions->push(new FilterOption(
                Assert::string($translator->get($visibility->labelKey())),
                $repositoryCountOfVisibility,
                [RepositoryFilter::VISIBILITY_PARAMETER => $visibility->value],
                null,
            ));
        }

        return $visibilityFilterOptions;
    }

    public function withSitesOfSource(string $source): self
    {
        return $this->whereHas('sites', static function (SiteBuilder $siteQuery) use ($source): void {
            $siteQuery->ofSource($source);
        });
    }

    private function inListedOrder(): self
    {
        return $this
            ->with('composerJson')
            ->withCount(['issues', 'pullRequests'])
            ->orderBy('name');
    }

    /**
     * @param list<ComposerType> $composerTypes
     */
    private function ofComposerTypes(array $composerTypes): self
    {
        return $this
            ->whereNotNull('composer_json_version')
            ->whereHas('composerJson', static function (Builder $composerJsonQuery) use ($composerTypes): void {
                $composerJsonQuery->whereIn('type', $composerTypes);
            });
    }

    private function storedFileOutOfDate(string $versionColumn, string $storedFileRelation): self
    {
        return $this->where(static function (self $repositoryQuery) use ($versionColumn, $storedFileRelation): void {
            $repositoryQuery
                ->where(static function (self $changedFileQuery) use ($versionColumn, $storedFileRelation): void {
                    $changedFileQuery
                        ->whereNotNull($versionColumn)
                        ->whereDoesntHave(
                            $storedFileRelation,
                            static function (Builder $storedFileQuery) use ($versionColumn): void {
                                $storedFileQuery->whereColumn(
                                    'version',
                                    sprintf('compass_repositories.%s', $versionColumn),
                                );
                            },
                        );
                })
                ->orWhere(static function (self $removedFileQuery) use ($versionColumn, $storedFileRelation): void {
                    $removedFileQuery
                        ->whereNull($versionColumn)
                        ->has($storedFileRelation);
                });
        });
    }
}
