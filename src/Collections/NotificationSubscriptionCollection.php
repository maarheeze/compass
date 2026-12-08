<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Models\NotificationSubscription;

use function array_values;
use function in_array;

/**
 * @extends Collection<array-key, NotificationSubscription>
 */
class NotificationSubscriptionCollection extends Collection
{
    public function alertLevel(NotificationChannel $notificationChannel): ?AlertLevel
    {
        return $this->firstWhere('channel', $notificationChannel)?->level;
    }

    /**
     * @return list<NotificationChannel>
     */
    public function notificationChannels(AlertLevel $alertLevel): array
    {
        return array_values($this
            ->filter(static function (NotificationSubscription $notificationSubscription) use ($alertLevel): bool {
                return in_array($notificationSubscription->level, $alertLevel->andLower(), true);
            })
            ->map(static function (NotificationSubscription $notificationSubscription): NotificationChannel {
                return $notificationSubscription->channel;
            })
            ->all());
    }
}
