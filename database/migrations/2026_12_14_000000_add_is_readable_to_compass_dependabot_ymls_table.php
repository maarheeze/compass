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
        Schema::table('compass_dependabot_ymls', static function (Blueprint $table): void {
            $table->boolean('is_readable')->nullable();
        });

        DB::table('compass_dependabot_ymls')
            ->whereNull('is_readable')
            ->update(['is_readable' => true]);

        Schema::table('compass_dependabot_ymls', static function (Blueprint $table): void {
            $table->boolean('is_readable')
                ->nullable(false)
                ->change();
        });
    }
};
