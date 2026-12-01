<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameAlertTypeIdentifier('compass_alerts', []);
        $this->renameAlertTypeIdentifier('compass_alert_checks', ['subject_type', 'subject_id']);
        $this->renameAlertTypeIdentifier('compass_notification_subscriptions', ['user_id', 'channel']);
    }

    /**
     * @param list<string> $uniqueColumns
     */
    private function renameAlertTypeIdentifier(string $table, array $uniqueColumns): void
    {
        if ($uniqueColumns !== []) {
            $onSameUniqueColumns = static function (JoinClause $join) use ($uniqueColumns): void {
                foreach ($uniqueColumns as $uniqueColumn) {
                    $join->on(sprintf('incompatible.%s', $uniqueColumn), '=', sprintf('incorrect.%s', $uniqueColumn));
                }
            };
            $supersededIds = DB::table(sprintf('%s as incompatible', $table))
                ->join(sprintf('%s as incorrect', $table), $onSameUniqueColumns)
                ->where('incompatible.alert_type_identifier', 'site-report-incompatible')
                ->where('incorrect.alert_type_identifier', 'site-report-incorrect')
                ->pluck('incompatible.id');

            DB::table($table)
                ->whereIn('id', $supersededIds)
                ->delete();
        }

        DB::table($table)
            ->where('alert_type_identifier', 'site-report-incompatible')
            ->update(['alert_type_identifier' => 'site-report-incorrect']);
    }
};
