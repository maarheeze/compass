<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\PhpConstraintEvaluator;
use Maarheeze\Compass\Alerts\Types\ComposerPhpConstraintBelowSites;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('condition observation observes a php constraint lower than the sites active now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'composer_json_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => '^8.3',
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.4',
    ]);

    $phpConstraintEvaluator = $this->application()->make(PhpConstraintEvaluator::class);
    $conditionObservation = $phpConstraintEvaluator->conditionObservation($repository);

    expect($conditionObservation->alertType)
        ->toBeInstanceOf(ComposerPhpConstraintBelowSites::class)
        ->and($conditionObservation->subject)
        ->toBe($repository)
        ->and($conditionObservation->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservation->observedAt->equalTo($now))
        ->toBeTrue();
});

test('condition observation observes a php constraint on the sites resolved', function (): void {
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'composer_json_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => '^8.4',
    ]);
    Site::factory()->create([
        'repository_url' => $repository->source_url,
        'php_version' => '8.4',
    ]);

    $phpConstraintEvaluator = $this->application()->make(PhpConstraintEvaluator::class);
    $conditionObservation = $phpConstraintEvaluator->conditionObservation($repository);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::RESOLVED);
});

test('condition observation observes a repository without sites not applicable', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'php_constraint' => '^8.3',
    ]);

    $phpConstraintEvaluator = $this->application()->make(PhpConstraintEvaluator::class);
    $conditionObservation = $phpConstraintEvaluator->conditionObservation($repository);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::NOT_APPLICABLE);
});
