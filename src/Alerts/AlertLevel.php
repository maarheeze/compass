<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Maarheeze\Compass\View\LabelledEnum;

use function array_filter;
use function array_flip;
use function array_values;
use function sprintf;

enum AlertLevel: string implements LabelledEnum
{
    case CRITICAL = 'critical';
    case NOTICE = 'notice';
    case WARNING = 'warning';

    /**
     * @return list<self>
     */
    public function andLower(): array
    {
        $order = $this->order();

        return array_values(array_filter(self::cases(), static function (self $alertLevel) use ($order): bool {
            return $alertLevel->order() >= $order;
        }));
    }

    public function labelKey(): string
    {
        return sprintf('compass::alert-level.%s', $this->name);
    }

    public function order(): int
    {
        $ordering = [
            self::CRITICAL->value,
            self::WARNING->value,
            self::NOTICE->value,
        ];

        return array_flip($ordering)[$this->value];
    }
}
