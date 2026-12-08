<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\View\RunTypeLabel;

test('collector label is the source and the label of the collector type', function (): void {
    $source = fake()->slug();

    $runTypeLabel = $this->application()->make(RunTypeLabel::class);
    $collectorLabel = $runTypeLabel->collectorLabel($source, CollectorType::PULL_REQUESTS);

    expect($collectorLabel)
        ->toBe(sprintf('%s · Pull requests', $source));
});

test('task label is the label of the task type', function (): void {
    $runTypeLabel = $this->application()->make(RunTypeLabel::class);
    $taskLabel = $runTypeLabel->taskLabel(TaskType::MEMBERSHIPS);

    expect($taskLabel)
        ->toBe('Memberships');
});
