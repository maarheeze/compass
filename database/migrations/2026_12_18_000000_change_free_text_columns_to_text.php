<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['compass_issues', 'compass_pull_requests'] as $issuesTable) {
            Schema::table($issuesTable, static function (Blueprint $table): void {
                $table->text('title')->change();
            });
        }

        foreach (['compass_alerts', 'compass_alert_history_entries'] as $alertsTable) {
            Schema::table($alertsTable, static function (Blueprint $table): void {
                $table->text('reason_value')
                    ->nullable()
                    ->change();
            });
        }

        Schema::table('compass_site_scheduled_tasks', static function (Blueprint $table): void {
            $table->text('command')->change();
        });
    }
};
