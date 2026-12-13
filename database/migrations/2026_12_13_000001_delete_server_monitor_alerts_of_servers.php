<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['compass_alerts', 'compass_alert_checks'] as $alertTable) {
            DB::table($alertTable)
                ->where('alert_type_identifier', 'server-monitor-alert')
                ->where('subject_type', 'server')
                ->delete();
        }
    }
};
