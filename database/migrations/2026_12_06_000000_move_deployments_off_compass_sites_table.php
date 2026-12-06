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
        Schema::create('compass_deployments', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('site_id')
                ->unique()
                ->constrained('compass_sites')
                ->cascadeOnDelete();

            $table->string('status');
            $table->string('commit_hash')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();

            $table->timestamps();
        });

        $now = CarbonImmutable::now();
        $deploymentsOfSites = DB::table('compass_sites')
            ->whereNotNull('deployment_status')
            ->whereNotNull('deployment_started_at')
            ->get([
                'id',
                'deployment_status',
                'deployed_commit_hash',
                'deployment_started_at',
                'deployment_ended_at',
            ]);

        foreach ($deploymentsOfSites as $deploymentOfSite) {
            DB::table('compass_deployments')->insert([
                'id' => Uuid::generate()->toString(),
                'site_id' => Assert::string($deploymentOfSite->id),
                'status' => Assert::string($deploymentOfSite->deployment_status),
                'commit_hash' => Assert::nullOrString($deploymentOfSite->deployed_commit_hash),
                'started_at' => Assert::string($deploymentOfSite->deployment_started_at),
                'ended_at' => Assert::nullOrString($deploymentOfSite->deployment_ended_at),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('compass_sites', static function (Blueprint $table): void {
            $table->dropColumn([
                'deployment_status',
                'deployed_commit_hash',
                'deployment_started_at',
                'deployment_ended_at',
            ]);
        });
    }
};
