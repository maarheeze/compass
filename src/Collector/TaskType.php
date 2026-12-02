<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum TaskType: string implements LabelledEnum
{
    case HISTORY = 'history';
    case MEMBERSHIPS = 'memberships';
    case SITE_ENDPOINTS = 'site_endpoints';
    case SITE_REPORTS = 'site_reports';

    /**
     * @return list<self>
     */
    public static function displayOrder(): array
    {
        return [
            self::SITE_REPORTS,
            self::SITE_ENDPOINTS,
            self::MEMBERSHIPS,
            self::HISTORY,
        ];
    }

    public function labelKey(): string
    {
        return sprintf('compass::task-type.%s', $this->name);
    }
}
