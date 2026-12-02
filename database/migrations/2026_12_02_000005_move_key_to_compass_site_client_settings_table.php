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
        Schema::table('compass_site_client_settings', static function (Blueprint $table): void {
            $table->string('key')
                ->nullable()
                ->unique();
        });

        $now = CarbonImmutable::now();
        $sitesWithKey = DB::table('compass_sites')
            ->whereNotNull('key')
            ->select(['id', 'key'])
            ->get();

        foreach ($sitesWithKey as $siteWithKey) {
            $siteId = Assert::string($siteWithKey->id);
            $key = Assert::string($siteWithKey->key);

            $settingsExist = DB::table('compass_site_client_settings')
                ->where('site_id', $siteId)
                ->exists();

            if ($settingsExist) {
                DB::table('compass_site_client_settings')
                    ->where('site_id', $siteId)
                    ->update(['key' => $key]);

                continue;
            }

            DB::table('compass_site_client_settings')->insert([
                'id' => Uuid::generate()->toString(),
                'site_id' => $siteId,
                'check' => 'automatic',
                'path' => null,
                'key' => $key,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('compass_sites', static function (Blueprint $table): void {
            $table->dropUnique('compass_sites_key_unique');
            $table->dropColumn('key');
        });
    }
};
