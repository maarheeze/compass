<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webmozart\Assert\Assert;

return new class extends Migration
{
    public function up(): void
    {
        $this->deleteDuplicateReports();

        Schema::table('compass_site_reports', static function (Blueprint $table): void {
            $table->unique('site_id');
        });

        Schema::table('compass_site_reports', static function (Blueprint $table): void {
            $table->dropUnique(['site_id', 'source']);
            $table->dropColumn('source');
        });
    }

    private function deleteDuplicateReports(): void
    {
        $duplicateReportIds = $this->duplicateReportIds();

        if ($duplicateReportIds === []) {
            return;
        }

        $duplicateEndpointIds = DB::table('compass_site_endpoints')
            ->whereIn('site_report_id', $duplicateReportIds)
            ->pluck('id')
            ->all();

        foreach (['compass_alerts', 'compass_alert_checks'] as $alertTable) {
            DB::table($alertTable)
                ->where('subject_type', 'site-report')
                ->whereIn('subject_id', $duplicateReportIds)
                ->delete();
            DB::table($alertTable)
                ->where('subject_type', 'site-endpoint')
                ->whereIn('subject_id', $duplicateEndpointIds)
                ->delete();
        }

        DB::table('compass_site_reports')
            ->whereIn('id', $duplicateReportIds)
            ->delete();
    }

    /**
     * @return list<string>
     */
    private function duplicateReportIds(): array
    {
        $reports = DB::table('compass_site_reports')
            ->orderBy('site_id')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'site_id']);

        $keptSiteIds = [];
        $duplicateReportIds = [];

        foreach ($reports as $report) {
            $siteId = Assert::string($report->site_id);

            if (array_key_exists($siteId, $keptSiteIds)) {
                $duplicateReportIds[] = Assert::string($report->id);

                continue;
            }

            $keptSiteIds[$siteId] = true;
        }

        return $duplicateReportIds;
    }
};
