<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Authentication;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Models\User;
use Psr\Clock\ClockInterface;
use Random\Randomizer;

use function bin2hex;

readonly class ForcedSignOut
{
    public function __construct(
        private ClockInterface $clock,
        private Randomizer $randomizer,
    ) {
    }

    public function signOut(User $user): void
    {
        $user->setRememberToken(bin2hex($this->randomizer->getBytes(30)));
        $user->signed_out_at = CarbonImmutable::instance($this->clock->now());
        $user->save();
    }
}
