<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('compass_runs')
            ->where('collector', 'site_reports')
            ->update([
                'task' => 'site_reports',
                'collector' => null,
                'source' => null,
            ]);
    }
};
