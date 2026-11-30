<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Repositories\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collections\CollectedRepositoryCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Composer\Jobs\CollectChangedComposerJsons;
use Maarheeze\Compass\Collector\Composer\Jobs\CollectChangedComposerLocks;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Dependabot\Jobs\CollectChangedDependabotYmls;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;
use Maarheeze\Compass\Collector\Events\RepositoriesCollected;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\Repositories\RepositoriesCollector;
use Maarheeze\Compass\Collector\Repositories\RepositorySynchroniser;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

class CollectRepositories implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function __construct(
        private readonly Uuid $runId,
        private readonly string $source,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Dispatcher $events,
        RepositorySynchroniser $repositorySynchroniser,
        SourceDrivers $sourceDrivers,
    ): void {
        $repositoriesCollector = $sourceDrivers->collector($this->source, RepositoriesCollector::class);

        $collectorLogger->info('Repositories collector started');

        foreach ($repositoriesCollector->repositories() as $collectedRepositories) {
            $collectedRepositoriesWithChangedPackageJson = $repositorySynchroniser
                ->collectedRepositoriesWithChangedPackageJson($collectedRepositories, $this->source);

            $repositorySynchroniser->storeRepositories($collectedRepositories, $this->source, $this->runId);

            $this->dispatchPackageJsonChanged($collectorLogger, $events, $collectedRepositoriesWithChangedPackageJson);

            $collectorLogger->debug('Repositories page collected', [
                'repository_count' => $collectedRepositories->count(),
            ]);
        }

        $repositorySynchroniser->markUncollectedMissing($this->source, $this->runId);

        $events->dispatch(new RepositoriesCollected($this->source));

        $collectorLogger->info('Repositories collector ended');

        Assert::isInstanceOf($this->batch(), Batch::class)
            ->add([
                new CollectChangedComposerJsons($this->runId, $this->source),
                new CollectChangedComposerLocks($this->runId, $this->source),
                new CollectChangedDependabotYmls($this->runId, $this->source),
            ]);
    }

    public function lockKey(): string
    {
        return $this->source;
    }

    private function dispatchPackageJsonChanged(
        CollectorLogger $collectorLogger,
        Dispatcher $events,
        CollectedRepositoryCollection $collectedRepositoriesWithChangedPackageJson,
    ): void {
        $repositoriesWithChangedPackageJson = Repository::query()
            ->ofSource($this->source)
            ->ofExternalIds($collectedRepositoriesWithChangedPackageJson->externalIds())
            ->get();

        foreach ($repositoriesWithChangedPackageJson as $repositoryWithChangedPackageJson) {
            $events->dispatch(new PackageJsonChanged($repositoryWithChangedPackageJson));

            $collectorLogger->debug('Package json changed', ['repository' => $repositoryWithChangedPackageJson->name]);
        }
    }
}
