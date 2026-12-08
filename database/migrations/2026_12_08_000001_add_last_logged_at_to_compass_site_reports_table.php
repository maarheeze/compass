<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compass_site_reports', static function (Blueprint $table): void {
            $table->timestamp('critical_last_logged_at')->nullable();
            $table->timestamp('warning_last_logged_at')->nullable();
            $table->timestamp('notice_last_logged_at')->nullable();
        });
    }
};
