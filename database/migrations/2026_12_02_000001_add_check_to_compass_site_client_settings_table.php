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
        Schema::table('compass_site_client_settings', static function (Blueprint $table): void {
            $table->string('check')->nullable();
        });

        DB::table('compass_site_client_settings')
            ->whereNull('check')
            ->update(['check' => 'automatic']);

        Schema::table('compass_site_client_settings', static function (Blueprint $table): void {
            $table->string('check')
                ->nullable(false)
                ->change();
        });
    }
};
