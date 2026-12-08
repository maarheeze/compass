<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Maarheeze\Compass\View\LabelledEnum;
use Webmozart\Assert\Assert;

use function array_search;
use function array_slice;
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
        return array_slice(self::bySeverity(), $this->order());
    }

    /**
     * @return list<self>
     */
    public static function bySeverity(): array
    {
        return [
            self::CRITICAL,
            self::WARNING,
            self::NOTICE,
        ];
    }

    public function labelKey(): string
    {
        return sprintf('compass::alert-level.%s', $this->name);
    }

    public function order(): int
    {
        return Assert::integer(array_search($this, self::bySeverity(), true));
    }
}
