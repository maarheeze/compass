<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ArrayRule;
use Illuminate\Validation\Rules\Enum;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Webmozart\Assert\Assert;

use function array_map;

class UpdateSettingsRequest extends FormRequest
{
    public function notificationSubscriptions(): NotificationSubscriptionCollection
    {
        $alertLevelsByNotificationChannel = $this->validated('notification_channels', []);
        Assert::isArray($alertLevelsByNotificationChannel);

        $notificationSubscriptions = new NotificationSubscriptionCollection();

        foreach ($alertLevelsByNotificationChannel as $notificationChannelValue => $alertLevelValue) {
            Assert::string($notificationChannelValue);

            if ($alertLevelValue === null) {
                continue;
            }

            Assert::string($alertLevelValue);

            $notificationSubscriptions->push(new NotificationSubscription([
                'channel' => NotificationChannel::from($notificationChannelValue),
                'level' => AlertLevel::from($alertLevelValue),
            ]));
        }

        return $notificationSubscriptions;
    }

    /**
     * @return array<string, list<ArrayRule|Enum|string>>
     */
    public function rules(): array
    {
        $notificationChannelValues = array_map(static function (NotificationChannel $notificationChannel): string {
            return $notificationChannel->value;
        }, NotificationChannel::cases());

        return [
            'notification_channels' => [
                Rule::array($notificationChannelValues),
            ],
            'notification_channels.*' => [
                'nullable',
                Rule::enum(AlertLevel::class),
            ],
        ];
    }
}
