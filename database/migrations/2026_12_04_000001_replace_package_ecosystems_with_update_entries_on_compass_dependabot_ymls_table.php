<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('compass_dependabot_ymls')->delete();

        Schema::table('compass_dependabot_ymls', static function (Blueprint $table): void {
            $table->dropColumn('package_ecosystems');
        });

        Schema::table('compass_dependabot_ymls', static function (Blueprint $table): void {
            $table->json('update_entries');
        });
    }
};
