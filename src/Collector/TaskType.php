<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Maarheeze\Compass\View\LabelledEnum;

use function sprintf;

enum TaskType: string implements LabelledEnum
{
    case MEMBERSHIPS = 'memberships';
    case SITE_ENDPOINTS = 'site_endpoints';

    /**
     * @return list<self>
     */
    public static function displayOrder(): array
    {
        return [
            self::SITE_ENDPOINTS,
            self::MEMBERSHIPS,
        ];
    }

    public function labelKey(): string
    {
        return sprintf('compass::task-type.%s', $this->name);
    }
}
