<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('compass_site_reports')
            ->whereIn('status', ['incompatible', 'installed', 'not-installed'])
            ->update(['status' => 'unknown']);
    }
};
