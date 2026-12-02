<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webmozart\Assert\Assert;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('compass_site_client_settings')
            ->whereIn('id', $this->duplicateSettingsIds())
            ->delete();

        Schema::table('compass_site_client_settings', static function (Blueprint $table): void {
            $table->unique('site_id');
        });

        Schema::table('compass_site_client_settings', static function (Blueprint $table): void {
            $table->dropUnique('compass_client_site_settings_site_id_source_unique');
            $table->dropColumn('source');
        });
    }

    /**
     * @return list<string>
     */
    private function duplicateSettingsIds(): array
    {
        $settings = DB::table('compass_site_client_settings')
            ->orderBy('site_id')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'site_id']);

        $keptSiteIds = [];
        $duplicateSettingsIds = [];

        foreach ($settings as $siteSettings) {
            $siteId = Assert::string($siteSettings->site_id);

            if (array_key_exists($siteId, $keptSiteIds)) {
                $duplicateSettingsIds[] = Assert::string($siteSettings->id);

                continue;
            }

            $keptSiteIds[$siteId] = true;
        }

        return $duplicateSettingsIds;
    }
};
