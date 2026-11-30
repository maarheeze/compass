<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\MissingState;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SubjectName;

test('missing state is the missing state of the subject', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);

    $subjectName = $this->application()->make(SubjectName::class, ['subject' => $site]);

    expect($subjectName->missingState)
        ->toBe(MissingState::MISSING);
});

test('render renders the subject name view', function (): void {
    $repository = Repository::factory()->create();

    $subjectName = $this->application()->make(SubjectName::class, ['subject' => $repository]);

    expect($subjectName->render()->name())
        ->toBe('compass::components.subject-name');
});
