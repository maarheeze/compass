<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collections\NavigationTabCollection;
use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Collector\RepositoryFiles;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\NavigationTab;
use Webmozart\Assert\Assert;

class RepositoryFileTabs extends Component
{
    public readonly NavigationTabCollection $tabs;

    public function __construct(
        Repository $repository,
        RepositoryFile $repositoryFile,
        RepositoryFiles $repositoryFiles,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        $this->tabs = new NavigationTabCollection(
            $repositoryFiles
                ->collectedFiles($repository)
                ->map(function (RepositoryFile $collectedFile) use ($repository, $repositoryFile, $urlGenerator): NavigationTab {
                    return new NavigationTab(
                        $urlGenerator->route(RouteName::REPOSITORY_FILE->value, [$repository, $collectedFile]),
                        $collectedFile->value,
                        null,
                        $collectedFile === $repositoryFile,
                        $this->rowCount($repository, $collectedFile),
                    );
                })
                ->all(),
        );
    }

    public function render(): View
    {
        return $this->view->make('compass::components.repository-file-tabs');
    }

    private function rowCount(Repository $repository, RepositoryFile $collectedFile): int
    {
        return match ($collectedFile) {
            RepositoryFile::COMPOSER_JSON => ComposerJsonPackage::query()->ofRepository($repository)->count(),
            RepositoryFile::COMPOSER_LOCK => ComposerLockPackage::query()->ofRepository($repository)->count(),
            RepositoryFile::DEPENDABOT_YML => Assert::isInstanceOf($repository->dependabotYml, DependabotYml::class)->update_entries->count(),
            RepositoryFile::PACKAGE_JSON => PackageJsonPackage::query()->ofRepository($repository)->count(),
            RepositoryFile::PACKAGE_LOCK => PackageLockPackage::query()->ofRepository($repository)->count(),
        };
    }
}
