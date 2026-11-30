<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\MissingState;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\MissingLabel;

test('badge type follows the missing state', function (MissingState $missingState, BadgeType $badgeType): void {
    $missingLabel = $this->application()->make(MissingLabel::class, ['missingState' => $missingState]);

    expect($missingLabel->badgeType)
        ->toBe($badgeType);
})->with([
    'ignored' => [MissingState::IGNORED, BadgeType::NEUTRAL],
    'missing' => [MissingState::MISSING, BadgeType::WARNING],
]);

test('is not built for a collected subject', function (): void {
    $this->application()->make(MissingLabel::class, ['missingState' => MissingState::COLLECTED]);
})->throws(LogicException::class);

test('render renders the missing label view', function (): void {
    $missingLabel = $this->application()->make(MissingLabel::class, ['missingState' => MissingState::MISSING]);

    expect($missingLabel->render()->name())
        ->toBe('compass::components.missing-label');
});
