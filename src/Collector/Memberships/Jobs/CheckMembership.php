<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Memberships\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Authentication\ForcedSignOut;
use Maarheeze\Compass\Authentication\MembershipNotAnswered;
use Maarheeze\Compass\Authentication\OrganisationMembership;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Models\User;

class CheckMembership implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;
    use SerializesModels;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly User $user,
    ) {
    }

    /**
     * @throws CollectingFailed
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Context $context,
        ForcedSignOut $forcedSignOut,
        OrganisationMembership $organisationMembership,
    ): void {
        $context->add('user', $this->user->nickname);

        try {
            $isActiveMember = $organisationMembership->isActiveMember($this->user->github_token);
        } catch (MembershipNotAnswered $membershipNotAnswered) {
            throw CollectingFailed::fromThrowable($membershipNotAnswered);
        }

        if ($isActiveMember) {
            $collectorLogger->debug('Membership confirmed');

            return;
        }

        $forcedSignOut->signOut($this->user);

        $collectorLogger->info('User signed out, no longer an active member');
    }

    public function lockKey(): string
    {
        return $this->user->id->toString();
    }
}
