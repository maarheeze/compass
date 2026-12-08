<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Models\User;

/**
 * @extends Builder<User>
 */
class UserBuilder extends Builder
{
    public function subscribedTo(AlertLevel $alertLevel): self
    {
        return $this->whereHas('notificationSubscriptions', static function (Builder $notificationSubscriptionQuery) use ($alertLevel): void {
            $notificationSubscriptionQuery->whereIn('level', $alertLevel->andLower());
        });
    }
}
