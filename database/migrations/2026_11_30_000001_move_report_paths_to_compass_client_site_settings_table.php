<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compass_client_site_settings', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('site_id')
                ->constrained('compass_sites')
                ->cascadeOnDelete();

            $table->string('source');
            $table->string('path')->nullable();

            $table->timestamps();

            $table->unique(['site_id', 'source']);
        });

        $now = CarbonImmutable::now();
        $reportsWithPath = DB::table('compass_site_reports')
            ->whereNotNull('path')
            ->select(['site_id', 'source', 'path'])
            ->get();

        foreach ($reportsWithPath as $reportWithPath) {
            DB::table('compass_client_site_settings')->insert([
                'id' => Uuid::generate()->toString(),
                'site_id' => Assert::string($reportWithPath->site_id),
                'source' => Assert::string($reportWithPath->source),
                'path' => Assert::string($reportWithPath->path),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('compass_site_reports', static function (Blueprint $table): void {
            $table->dropColumn('path');
        });
    }
};
