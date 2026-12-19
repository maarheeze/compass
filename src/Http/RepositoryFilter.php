<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Analyser\Composer\RepositoryKind;
use Maarheeze\Compass\Collector\Repositories\RepositoryVisibility;
use Maarheeze\Compass\Models\Builders\RepositoryBuilder;
use Maarheeze\Compass\View\Filter;
use Webmozart\Assert\Assert;

readonly class RepositoryFilter
{
    public const string KIND_PARAMETER = 'kind';
    public const string PHP_CONSTRAINT_PARAMETER = 'php';
    public const string VISIBILITY_PARAMETER = 'visibility';

    public function __construct(
        public ?RepositoryKind $kind,
        public ?RepositoryVisibility $visibility,
        public ?string $phpConstraint,
    ) {
    }

    public function kindFilter(RepositoryBuilder $repositories, Translator $translator): Filter
    {
        return new Filter(
            Assert::string($translator->get('compass::repository.kind')),
            [self::KIND_PARAMETER],
            $this
                ->repositoriesOfPhpConstraint($this->repositoriesOfVisibility($repositories))
                ->kindFilterOptions($translator),
        );
    }

    public function phpConstraintFilter(RepositoryBuilder $repositories, Translator $translator): Filter
    {
        return new Filter(
            Assert::string($translator->get('compass::repository.php')),
            [self::PHP_CONSTRAINT_PARAMETER],
            $this
                ->repositoriesOfVisibility($this->repositoriesOfKind($repositories))
                ->phpConstraintFilterOptions(),
        );
    }

    public function repositories(RepositoryBuilder $repositories): RepositoryBuilder
    {
        return $this->repositoriesOfPhpConstraint(
            $this->repositoriesOfVisibility($this->repositoriesOfKind($repositories)),
        );
    }

    public function visibilityFilter(RepositoryBuilder $repositories, Translator $translator): Filter
    {
        return new Filter(
            Assert::string($translator->get('compass::repository.visibility')),
            [self::VISIBILITY_PARAMETER],
            $this
                ->repositoriesOfPhpConstraint($this->repositoriesOfKind($repositories))
                ->visibilityFilterOptions($translator),
        );
    }

    private function repositoriesOfKind(RepositoryBuilder $repositories): RepositoryBuilder
    {
        if ($this->kind === null) {
            return $repositories;
        }

        return $repositories->ofKind($this->kind);
    }

    private function repositoriesOfPhpConstraint(RepositoryBuilder $repositories): RepositoryBuilder
    {
        if ($this->phpConstraint === null) {
            return $repositories;
        }

        return $repositories->ofPhpConstraint($this->phpConstraint);
    }

    private function repositoriesOfVisibility(RepositoryBuilder $repositories): RepositoryBuilder
    {
        if ($this->visibility === null) {
            return $repositories;
        }

        return $repositories->ofVisibility($this->visibility);
    }
}
