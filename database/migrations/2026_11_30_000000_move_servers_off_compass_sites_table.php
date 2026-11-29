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
        Schema::create('compass_servers', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('source');
            $table->string('external_id');
            $table->string('name');
            $table->string('ip_address')->nullable();

            $table->timestamps();

            $table->unique(['source', 'external_id']);
        });

        Schema::table('compass_sites', static function (Blueprint $table): void {
            $table->foreignUuid('server_id')
                ->nullable()
                ->constrained('compass_servers');
        });

        $now = CarbonImmutable::now();
        $serversOfSites = DB::table('compass_sites')
            ->select(['source', 'server_external_id', 'server_name', 'server_ip_address'])
            ->get();
        $serverIds = [];

        foreach ($serversOfSites as $serverOfSite) {
            $source = Assert::string($serverOfSite->source);
            $serverExternalId = Assert::string($serverOfSite->server_external_id);
            $serverKey = sprintf('%s:%s', $source, $serverExternalId);

            if (array_key_exists($serverKey, $serverIds)) {
                continue;
            }

            $serverIds[$serverKey] = Uuid::generate()->toString();

            DB::table('compass_servers')->insert([
                'id' => $serverIds[$serverKey],
                'source' => $source,
                'external_id' => $serverExternalId,
                'name' => Assert::string($serverOfSite->server_name),
                'ip_address' => Assert::nullOrString($serverOfSite->server_ip_address),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('compass_sites')
                ->where('source', $source)
                ->where('server_external_id', $serverExternalId)
                ->update(['server_id' => $serverIds[$serverKey]]);
        }

        Schema::table('compass_sites', static function (Blueprint $table): void {
            $table->uuid('server_id')
                ->nullable(false)
                ->change();
            $table->dropColumn(['server_external_id', 'server_name', 'server_ip_address']);
        });
    }
};
