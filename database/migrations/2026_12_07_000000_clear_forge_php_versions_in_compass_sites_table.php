<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('compass_sites')
            ->where('php_version', 'like', 'php%')
            ->update(['php_version' => null]);
    }
};
