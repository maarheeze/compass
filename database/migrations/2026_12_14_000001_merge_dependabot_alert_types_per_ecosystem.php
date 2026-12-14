<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $renamedIdentifiers = [
            'dependabot-composer-missing' => 'dependabot-composer-not-as-required',
            'dependabot-composer-config-differs' => 'dependabot-composer-not-as-required',
            'dependabot-npm-missing' => 'dependabot-npm-not-as-required',
            'dependabot-npm-config-differs' => 'dependabot-npm-not-as-required',
        ];

        foreach ($renamedIdentifiers as $oldIdentifier => $newIdentifier) {
            $this->renameAlertTypeIdentifier('compass_alerts', [], $oldIdentifier, $newIdentifier);
            $this->renameAlertTypeIdentifier(
                'compass_alert_checks',
                ['subject_type', 'subject_id'],
                $oldIdentifier,
                $newIdentifier,
            );
        }
    }

    /**
     * @param list<string> $uniqueColumns
     */
    private function renameAlertTypeIdentifier(
        string $table,
        array $uniqueColumns,
        string $oldIdentifier,
        string $newIdentifier,
    ): void {
        if ($uniqueColumns !== []) {
            $onSameUniqueColumns = static function (JoinClause $join) use ($uniqueColumns): void {
                foreach ($uniqueColumns as $uniqueColumn) {
                    $join->on(sprintf('old.%s', $uniqueColumn), '=', sprintf('new.%s', $uniqueColumn));
                }
            };
            $supersededIds = DB::table(sprintf('%s as old', $table))
                ->join(sprintf('%s as new', $table), $onSameUniqueColumns)
                ->where('old.alert_type_identifier', $oldIdentifier)
                ->where('new.alert_type_identifier', $newIdentifier)
                ->pluck('old.id');

            DB::table($table)
                ->whereIn('id', $supersededIds)
                ->delete();
        }

        DB::table($table)
            ->where('alert_type_identifier', $oldIdentifier)
            ->update(['alert_type_identifier' => $newIdentifier]);
    }
};
