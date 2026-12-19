<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Types\ComposerMinimumStabilityUnstable;
use Maarheeze\Compass\Alerts\Types\ComposerNotAsRequired;
use Maarheeze\Compass\Analyser\Composer\RepositoryKind;
use Maarheeze\Compass\Collections\AlertCheckCollection;
use Maarheeze\Compass\Collections\AlertCollection;
use Maarheeze\Compass\Collections\ComposerJsonPackageCollection;
use Maarheeze\Compass\Collections\ComposerLockPackageCollection;
use Maarheeze\Compass\Collections\IssueCollection;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Collections\PullRequestCollection;
use Maarheeze\Compass\Collections\SecurityAlertCollection;
use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Collector\Repositories\RepositoryVisibility;
use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\RepositoryFilter;
use Maarheeze\Compass\Http\Requests\RepositoryNavigationTabsRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Filter;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Compass\View\RepositoryNavigationTab;
use Webmozart\Assert\Assert;

test('index contains the repositories', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories) use ($repository): bool {
        return Assert::isInstanceOf($viewRepositories->sole(), Repository::class)->is($repository);
    });
});

test('index counts the issues of the repositories', function (): void {
    $repository = Repository::factory()->create();
    Issue::factory()->create(['repository_id' => $repository->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories): bool {
        return Assert::isInstanceOf($viewRepositories->sole(), Repository::class)->issues_count === 1;
    });
});

test('index counts the pull requests of the repositories', function (): void {
    $repository = Repository::factory()->create();
    PullRequest::factory()->create(['repository_id' => $repository->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories): bool {
        return Assert::isInstanceOf($viewRepositories->sole(), Repository::class)->pull_requests_count === 1;
    });
});

test('index on a kind contains only the repositories of that kind', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);
    Repository::factory()->create(['composer_json_version' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::KIND_PARAMETER => RepositoryKind::LIBRARY->value]));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories) use ($repository): bool {
        return Assert::isInstanceOf($viewRepositories->sole(), Repository::class)->is($repository);
    });
});

test('index on a visibility contains only the repositories of that visibility', function (): void {
    $repository = Repository::factory()->create(['visibility' => RepositoryVisibility::PRIVATE]);
    Repository::factory()->create(['visibility' => RepositoryVisibility::PUBLIC]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PRIVATE->value]));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories) use ($repository): bool {
        return Assert::isInstanceOf($viewRepositories->sole(), Repository::class)->is($repository);
    });
});

test('index on a php constraint contains only the repositories of that php constraint', function (): void {
    $phpConstraint = fake()->unique()->numerify('^#.#');
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id, 'php_constraint' => $phpConstraint]);
    $otherRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $otherRepository->id, 'php_constraint' => fake()->unique()->numerify('^#.#')]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => $phpConstraint]));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories) use ($repository): bool {
        return Assert::isInstanceOf($viewRepositories->sole(), Repository::class)->is($repository);
    });
});

test('index runs no more queries for three repositories than for one', function (): void {
    Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $connection = $this->application()->make(Connection::class);
    $connection->enableQueryLog();
    $this->get(route(RouteName::REPOSITORIES));
    $queryCountForOneRepository = count($connection->getQueryLog());
    Repository::factory()
        ->count(2)
        ->create();
    $connection->flushQueryLog();

    $this->get(route(RouteName::REPOSITORIES));

    expect(count($connection->getQueryLog()))
        ->toBeLessThanOrEqual($queryCountForOneRepository);
});

test('index shows the configured number of repositories per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.items_per_page', $itemsPerPage);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories) use ($itemsPerPage): bool {
        return $viewRepositories->perPage() === $itemsPerPage;
    });
});

test('index on a kind keeps the kind on the other pages', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::KIND_PARAMETER => RepositoryKind::OTHER->value]));

    $response->assertViewHas('repositories', static function (LengthAwarePaginator $viewRepositories): bool {
        return $viewRepositories->url(2) === route(RouteName::REPOSITORIES, [
            RepositoryFilter::KIND_PARAMETER => RepositoryKind::OTHER->value,
            'page' => 2,
        ]);
    });
});

test('index contains the kind filter of the repository filter', function (): void {
    Repository::factory()->create(['composer_json_version' => null]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::KIND_PARAMETER => RepositoryKind::PROJECT->value]));

    $response->assertViewHas('kindFilter', static function (Filter $viewKindFilter): bool {
        $otherOption = $viewKindFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
            return $filterOption->queryParameters === [RepositoryFilter::KIND_PARAMETER => RepositoryKind::OTHER->value];
        });

        return $otherOption->count === 1;
    });
});

test('index contains the visibility filter of the repository filter', function (): void {
    Repository::factory()->create(['visibility' => RepositoryVisibility::PUBLIC]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PRIVATE->value]));

    $response->assertViewHas('visibilityFilter', static function (Filter $viewVisibilityFilter): bool {
        $publicOption = $viewVisibilityFilter->options->firstOrFail(static function (FilterOption $filterOption): bool {
            return $filterOption->queryParameters === [RepositoryFilter::VISIBILITY_PARAMETER => RepositoryVisibility::PUBLIC->value];
        });

        return $publicOption->count === 1;
    });
});

test('index contains the php constraint filter of the repository filter', function (): void {
    $otherPhpConstraint = fake()->unique()->numerify('^#.#');
    $otherRepository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $otherRepository->id, 'php_constraint' => $otherPhpConstraint]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => fake()->unique()->numerify('^#.#')]));

    $response->assertViewHas('phpConstraintFilter', static function (Filter $viewPhpConstraintFilter) use ($otherPhpConstraint): bool {
        $otherPhpConstraintOption = $viewPhpConstraintFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherPhpConstraint): bool {
            return $filterOption->queryParameters === [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => $otherPhpConstraint];
        });

        return $otherPhpConstraintOption->count === 1;
    });
});

test('index refuses a php constraint that is not a string', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::PHP_CONSTRAINT_PARAMETER => [fake()->numerify('^#.#')]]));

    $response->assertInvalid(RepositoryFilter::PHP_CONSTRAINT_PARAMETER);
});

test('index refuses an unknown kind', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::KIND_PARAMETER => fake()->word()]));

    $response->assertInvalid(RepositoryFilter::KIND_PARAMETER);
});

test('index refuses an unknown visibility', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORIES, [RepositoryFilter::VISIBILITY_PARAMETER => fake()->word()]));

    $response->assertInvalid(RepositoryFilter::VISIBILITY_PARAMETER);
});

test('show contains the repository', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas('repository', static function (Repository $viewRepository) use ($repository): bool {
        return $viewRepository->is($repository);
    });
});

test('show contains the kind of the repository', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas('kind', RepositoryKind::LIBRARY);
});

test('show contains the alerts of the repository newest first', function (): void {
    $repository = Repository::factory()->create();
    $earlierAlert = Alert::factory()
        ->active()
        ->composerNotAsRequired()
        ->for($repository, 'subject')
        ->create(['created_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $laterAlert = Alert::factory()
        ->active()
        ->composerNotAsRequired()
        ->for($repository, 'subject')
        ->create(['created_at' => fake()->dateTimeBetween('-1 month')]);
    Alert::factory()
        ->composerNotAsRequired()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts) use ($earlierAlert, $laterAlert): bool {
        return $viewAlerts->count() === 2
            && $viewAlerts->first()?->id->equals($laterAlert->id)
            && $viewAlerts->last()?->id->equals($earlierAlert->id);
    });
});

test('show leaves out the alerts of the security alerts of the repository', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->active()
        ->securityAlertCritical()
        ->for(SecurityAlert::factory()->for($repository), 'subject')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts): bool {
        return $viewAlerts->isEmpty();
    });
});

test('show leaves out the alerts of the repository that are marked done', function (): void {
    $repository = Repository::factory()->create();
    Alert::factory()
        ->composerNotAsRequired()
        ->done()
        ->for($repository, 'subject')
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts): bool {
        return $viewAlerts->isEmpty();
    });
});

test('show links to the recent alerts of the repository', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas(
        'recentAlertsUrl',
        route(RouteName::ALERTS, AlertHistoryEntryFilter::repositoryRouteParameters($repository)),
    );
});

test('show loads the assignee of the alerts of the repository', function (): void {
    $alert = Alert::factory()
        ->active()
        ->composerNotAsRequired()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $alert->subject_id));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts): bool {
        return $viewAlerts->sole()->relationLoaded('assignee');
    });
});

test('show contains the checks of the repository that apply', function (): void {
    $repository = Repository::factory()->create();
    $applicableAlertCheck = AlertCheck::factory()
        ->for($repository, 'subject')
        ->create([
            'alert_type_identifier' => new ComposerNotAsRequired()->identifier(),
            'condition' => fake()->randomElement([ConditionState::ACTIVE, ConditionState::RESOLVED]),
        ]);
    AlertCheck::factory()
        ->for($repository, 'subject')
        ->create([
            'alert_type_identifier' => new ComposerMinimumStabilityUnstable()->identifier(),
            'condition' => ConditionState::NOT_APPLICABLE,
        ]);
    AlertCheck::factory()
        ->for(Repository::factory(), 'subject')
        ->create(['condition' => ConditionState::ACTIVE]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas(
        'alertChecks',
        static function (AlertCheckCollection $viewAlertChecks) use ($applicableAlertCheck): bool {
            return $viewAlertChecks->sole()->is($applicableAlertCheck);
        },
    );
});

test('show loads whether the alerts of the checks of the repository are muted', function (): void {
    $alert = Alert::factory()
        ->active()
        ->muted()
        ->composerNotAsRequired()
        ->create();
    AlertCheck::factory()
        ->for($alert->subject, 'subject')
        ->create([
            'alert_type_identifier' => $alert->alert_type_identifier,
            'condition' => ConditionState::ACTIVE,
        ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $alert->subject_id));

    $response->assertViewHas('alertChecks', static function (AlertCheckCollection $viewAlertChecks): bool {
        return $viewAlertChecks->sole()->alert_is_muted === true;
    });
});

test('issues contains the issues of the repository oldest first', function (): void {
    $repository = Repository::factory()->create();
    $newerIssue = Issue::factory()->create([
        'repository_id' => $repository->id,
        'opened_at' => fake()->dateTimeBetween('-1 month'),
    ]);
    $olderIssue = Issue::factory()->create([
        'repository_id' => $repository->id,
        'opened_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_ISSUES, $repository));

    $response->assertViewHas('issues', static function (IssueCollection $viewIssues) use ($newerIssue, $olderIssue): bool {
        return $viewIssues->first()?->id->equals($olderIssue->id)
            && $viewIssues->last()?->id->equals($newerIssue->id);
    });
});

test('issues orders the issues of the repository by the configured issue type order', function (): void {
    $repository = Repository::factory()->create();
    $featureIssue = Issue::factory()->create([
        'repository_id' => $repository->id,
        'type' => IssueType::FEATURE,
    ]);
    $bugIssue = Issue::factory()->create([
        'repository_id' => $repository->id,
        'type' => IssueType::BUG,
    ]);
    $this->setConfiguration('compass.issue_type_order', [IssueType::BUG, IssueType::FEATURE]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_ISSUES, $repository));

    $response->assertViewHas(
        'issues',
        static function (IssueCollection $viewIssues) use ($bugIssue, $featureIssue): bool {
            return $viewIssues->first()?->is($bugIssue)
                && $viewIssues->last()?->is($featureIssue);
        },
    );
});

test('pull requests contains the pull requests of the repository newest first', function (): void {
    $repository = Repository::factory()->create();
    $olderPullRequest = PullRequest::factory()->create([
        'repository_id' => $repository->id,
        'opened_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);
    $newerPullRequest = PullRequest::factory()->create([
        'repository_id' => $repository->id,
        'opened_at' => fake()->dateTimeBetween('-1 month'),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_PULL_REQUESTS, $repository));

    $response->assertViewHas(
        'pullRequests',
        static function (PullRequestCollection $viewPullRequests) use ($newerPullRequest, $olderPullRequest): bool {
            return $viewPullRequests->first()?->id->equals($newerPullRequest->id)
                && $viewPullRequests->last()?->id->equals($olderPullRequest->id);
        },
    );
});

test('security alerts contains the open security alerts of the repository', function (): void {
    $repository = Repository::factory()->create();
    $securityAlert = SecurityAlert::factory()->create(['repository_id' => $repository->id]);
    SecurityAlert::factory()->create(['repository_id' => Repository::factory()]);
    SecurityAlert::factory()->create([
        'repository_id' => $repository->id,
        'closed_at' => fake()->dateTime(),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_SECURITY_ALERTS, $repository));

    $response->assertViewHas(
        'securityAlerts',
        static function (SecurityAlertCollection $viewSecurityAlerts) use ($securityAlert): bool {
            return $viewSecurityAlerts->sole()->id->equals($securityAlert->id);
        },
    );
});

test('files sends the user to the first collected file of the repository', function (): void {
    $repository = Repository::factory()->create();
    ComposerLock::factory()->create(['repository_id' => $repository->id]);
    ComposerJson::factory()->create(['repository_id' => $repository->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILES, $repository));

    $response->assertRedirect(route(RouteName::REPOSITORY_FILE, [$repository, RepositoryFile::COMPOSER_JSON]));
});

test('files shows that no files are collected for a repository without files', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILES, $repository));

    $response->assertViewIs('compass::repositories.files.none');
});

test('file is not found for a file the repository does not have', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$repository, RepositoryFile::COMPOSER_JSON]));

    $response->assertNotFound();
});

test('file shows the dependabot yml of the repository', function (): void {
    $dependabotYml = DependabotYml::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$dependabotYml->repository_id, RepositoryFile::DEPENDABOT_YML]));

    $response->assertViewIs('compass::repositories.files.dependabot-yml');
});

test('file contains the production packages of the repository', function (): void {
    $productionPackage = ComposerJsonPackage::factory()->create(['section' => PackageSection::PRODUCTION]);
    ComposerJsonPackage::factory()->create([
        'composer_json_id' => $productionPackage->composer_json_id,
        'section' => PackageSection::DEVELOPMENT,
    ]);
    ComposerJsonPackage::factory()->create(['section' => PackageSection::PRODUCTION]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$productionPackage->composerJson->repository_id, RepositoryFile::COMPOSER_JSON]));

    $response->assertViewHas(
        'productionPackages',
        static function (ComposerJsonPackageCollection $viewProductionPackages) use ($productionPackage): bool {
            return $viewProductionPackages->sole()->is($productionPackage);
        },
    );
});

test('file contains the development packages of the repository', function (): void {
    $developmentPackage = ComposerJsonPackage::factory()->create(['section' => PackageSection::DEVELOPMENT]);
    ComposerJsonPackage::factory()->create([
        'composer_json_id' => $developmentPackage->composer_json_id,
        'section' => PackageSection::PRODUCTION,
    ]);
    ComposerJsonPackage::factory()->create(['section' => PackageSection::DEVELOPMENT]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$developmentPackage->composerJson->repository_id, RepositoryFile::COMPOSER_JSON]));

    $response->assertViewHas(
        'developmentPackages',
        static function (ComposerJsonPackageCollection $viewDevelopmentPackages) use ($developmentPackage): bool {
            return $viewDevelopmentPackages->sole()->is($developmentPackage);
        },
    );
});

test('file contains the locked packages of the repository', function (): void {
    $lockedPackage = ComposerLockPackage::factory()->create();
    ComposerLockPackage::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$lockedPackage->composerLock->repository_id, RepositoryFile::COMPOSER_LOCK]));

    $response->assertViewHas(
        'lockedPackages',
        static function (ComposerLockPackageCollection $viewLockedPackages) use ($lockedPackage): bool {
            return $viewLockedPackages->sole()->is($lockedPackage);
        },
    );
});

test('file contains the npm production packages of the repository', function (): void {
    $productionPackage = PackageJsonPackage::factory()->create(['section' => PackageSection::PRODUCTION]);
    PackageJsonPackage::factory()->create([
        'package_json_id' => $productionPackage->package_json_id,
        'section' => PackageSection::DEVELOPMENT,
    ]);
    PackageJsonPackage::factory()->create(['section' => PackageSection::PRODUCTION]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$productionPackage->packageJson->repository_id, RepositoryFile::PACKAGE_JSON]));

    $response->assertViewHas(
        'npmProductionPackages',
        static function (PackageJsonPackageCollection $viewProductionPackages) use ($productionPackage): bool {
            return $viewProductionPackages->sole()->is($productionPackage);
        },
    );
});

test('file contains the npm development packages of the repository', function (): void {
    $developmentPackage = PackageJsonPackage::factory()->create(['section' => PackageSection::DEVELOPMENT]);
    PackageJsonPackage::factory()->create([
        'package_json_id' => $developmentPackage->package_json_id,
        'section' => PackageSection::PRODUCTION,
    ]);
    PackageJsonPackage::factory()->create(['section' => PackageSection::DEVELOPMENT]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$developmentPackage->packageJson->repository_id, RepositoryFile::PACKAGE_JSON]));

    $response->assertViewHas(
        'npmDevelopmentPackages',
        static function (PackageJsonPackageCollection $viewDevelopmentPackages) use ($developmentPackage): bool {
            return $viewDevelopmentPackages->sole()->is($developmentPackage);
        },
    );
});

test('file contains the npm locked packages of the repository', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();
    PackageLockPackage::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_FILE, [$lockedPackage->packageLock->repository_id, RepositoryFile::PACKAGE_LOCK]));

    $response->assertViewHas(
        'npmLockedPackages',
        static function (PackageLockPackageCollection $viewLockedPackages) use ($lockedPackage): bool {
            return $viewLockedPackages->sole()->is($lockedPackage);
        },
    );
});

test('sites contains the sites of the repository', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()->create(['repository_url' => $repository->source_url]);
    Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY_SITES, $repository));

    $response->assertViewHas('sites', static function (SiteCollection $viewSites) use ($site): bool {
        return $viewSites->sole()->is($site);
    });
});

test('delete deletes a missing repository', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->delete(route(RouteName::REPOSITORY_DELETE, $repository));

    $this->assertModelMissing($repository);
});

test('delete sends the user back to the dashboard', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->delete(route(RouteName::REPOSITORY_DELETE, $repository));

    $response->assertRedirect(route(RouteName::DASHBOARD));
});

test('delete is not found for a collected repository', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->delete(route(RouteName::REPOSITORY_DELETE, $repository));

    $response->assertNotFound();
});

test('ignore marks a missing repository ignored', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->post(route(RouteName::REPOSITORY_IGNORE, $repository));

    expect($repository->refresh()->missing_ignored_at)
        ->toBeInstanceOf(CarbonImmutable::class);
});

test('ignore sends the user back to the dashboard', function (): void {
    $repository = Repository::factory()->create(['missing_at' => fake()->dateTime()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->post(route(RouteName::REPOSITORY_IGNORE, $repository));

    $response->assertRedirect(route(RouteName::DASHBOARD));
});

test('show links the alerts to their live url', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::REPOSITORY, $repository));

    $response->assertViewHas('alertsLiveUrl', route(RouteName::LIVE_REPOSITORY_ALERTS, $repository));
});

test('alerts renders the subject alerts', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_ALERTS, Repository::factory()->create()));

    $response->assertViewIs('compass::components.subject-alerts');
});

test('alerts contains the alerts of the repository that are not done', function (): void {
    $repository = Repository::factory()->create();
    $alert = Alert::factory()
        ->active()
        ->for($repository, 'subject')
        ->create();
    Alert::factory()
        ->done()
        ->for($repository, 'subject')
        ->create();
    Alert::factory()
        ->active()
        ->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_ALERTS, $repository));

    $response->assertViewHas('alerts', static function (AlertCollection $viewAlerts) use ($alert): bool {
        return $viewAlerts->sole()->is($alert);
    });
});

test('alerts links the alerts to their live url', function (): void {
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_ALERTS, $repository));

    $response->assertViewHas('liveUrl', route(RouteName::LIVE_REPOSITORY_ALERTS, $repository));
});

test('tabs render the repository tabs', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_TABS, Repository::factory()->create()));

    $response->assertViewIs('compass::components.repository-tabs');
});

test('tabs hand over the active repository navigation tab of the url', function (): void {
    $repository = Repository::factory()->create();
    $activeRepositoryNavigationTab = Assert::isInstanceOf(fake()->randomElement(RepositoryNavigationTab::cases()), RepositoryNavigationTab::class);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_TABS, [$repository, RepositoryNavigationTabsRequest::ACTIVE_PARAMETER => $activeRepositoryNavigationTab->value]));

    $response->assertViewHas('activeRepositoryNavigationTab', $activeRepositoryNavigationTab);
});

test('tabs hand over no active repository navigation tab without one in the url', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_TABS, Repository::factory()->create()));

    $response->assertViewHas('activeRepositoryNavigationTab', static function (?RepositoryNavigationTab $activeRepositoryNavigationTab): bool {
        return $activeRepositoryNavigationTab === null;
    });
});

test('tabs reject an unknown active tab', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::LIVE_REPOSITORY_TABS, [Repository::factory()->create(), RepositoryNavigationTabsRequest::ACTIVE_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(RepositoryNavigationTabsRequest::ACTIVE_PARAMETER);
});
