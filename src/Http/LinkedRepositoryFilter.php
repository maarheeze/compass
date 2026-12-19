<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Models\Builders\IssueBuilder;
use Maarheeze\Compass\Models\Builders\PullRequestBuilder;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

readonly class LinkedRepositoryFilter
{
    public const string REPOSITORY_PARAMETER = 'repository';
    public const string WITHOUT_REPOSITORY_PARAMETER = 'without_repository';
    public const string WITHOUT_REPOSITORY_VALUE = 'true';

    private function __construct(
        private Repository|WithoutRepository|null $selection,
    ) {
    }

    public static function everyRepository(): self
    {
        return new self(null);
    }

    public static function ofRepository(Repository $repository): self
    {
        return new self($repository);
    }

    public static function withoutRepository(): self
    {
        return new self(new WithoutRepository());
    }

    public static function repositoriesFilter(
        FilterOptionCollection $repositoryFilterOptions,
        Translator $translator,
    ): Filter {
        return new Filter(
            Assert::string($translator->get('compass::repository.repositories')),
            [self::REPOSITORY_PARAMETER, self::WITHOUT_REPOSITORY_PARAMETER],
            $repositoryFilterOptions,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function repositoryRouteParameters(Repository $repository): array
    {
        return [self::REPOSITORY_PARAMETER => $repository->id->toString()];
    }

    /**
     * @return array<string, string>
     */
    public static function withoutRepositoryRouteParameters(): array
    {
        return [self::WITHOUT_REPOSITORY_PARAMETER => self::WITHOUT_REPOSITORY_VALUE];
    }

    public function issues(IssueBuilder $issues): IssueBuilder
    {
        return match (true) {
            $this->selection instanceof Repository => $issues->ofRepository($this->selection),
            $this->selection instanceof WithoutRepository => $issues->withoutRepository(),
            default => $issues,
        };
    }

    public function pullRequests(PullRequestBuilder $pullRequests): PullRequestBuilder
    {
        return match (true) {
            $this->selection instanceof Repository => $pullRequests->ofRepository($this->selection),
            $this->selection instanceof WithoutRepository => $pullRequests->withoutRepository(),
            default => $pullRequests,
        };
    }
}
