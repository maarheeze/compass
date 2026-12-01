<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\SiteReportStatusBadge;

test('badge type follows the site report status', function (SiteReportStatus $siteReportStatus, BadgeType $badgeType): void {
    $siteReportStatusBadge = $this->application()->make(SiteReportStatusBadge::class, ['status' => $siteReportStatus]);

    expect($siteReportStatusBadge->badgeType)
        ->toBe($badgeType);
})->with([
    'incorrect' => [SiteReportStatus::INCORRECT, BadgeType::DANGER],
    'ok' => [SiteReportStatus::OK, BadgeType::SUCCESS],
    'unknown' => [SiteReportStatus::UNKNOWN, BadgeType::NEUTRAL],
    'unauthorised' => [SiteReportStatus::UNAUTHORISED, BadgeType::DANGER],
]);
