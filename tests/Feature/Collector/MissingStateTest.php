<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\MissingState;

test('has a badge unless the subject is collected', function (MissingState $missingState, bool $hasBadge): void {
    expect($missingState->hasBadge())
        ->toBe($hasBadge);
})->with([
    'collected' => [MissingState::COLLECTED, false],
    'ignored' => [MissingState::IGNORED, true],
    'missing' => [MissingState::MISSING, true],
]);
