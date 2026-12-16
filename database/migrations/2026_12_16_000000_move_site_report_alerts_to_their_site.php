<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $alertTypeIdentifiers = [
            'site-debug-enabled',
            'site-log-entry-critical',
            'site-log-entry-notice',
            'site-log-entry-warning',
            'site-not-in-production',
            'site-on-forge-domain',
            'site-scheduler-not-running',
        ];
        $siteIdsBySiteReportId = DB::table('compass_site_reports')->pluck('site_id', 'id');

        foreach ($siteIdsBySiteReportId as $siteReportId => $siteId) {
            foreach (['compass_alerts', 'compass_alert_checks'] as $alertTable) {
                DB::table($alertTable)
                    ->where('subject_type', 'site-report')
                    ->where('subject_id', $siteReportId)
                    ->whereIn('alert_type_identifier', $alertTypeIdentifiers)
                    ->update([
                        'subject_type' => 'site',
                        'subject_id' => $siteId,
                    ]);
            }
        }
    }
};
