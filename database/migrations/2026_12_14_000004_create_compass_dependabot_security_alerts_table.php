<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compass_dependabot_security_alerts', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('repository_id')
                ->nullable()
                ->index()
                ->constrained('compass_repositories')
                ->nullOnDelete();

            $table->string('source');
            $table->string('repository_lookup_key');
            $table->string('external_reference');
            $table->string('severity');
            $table->string('package_name');
            $table->string('ecosystem');
            $table->text('summary');
            $table->string('source_url');
            $table->timestamp('opened_at');
            $table->string('run_id');
            $table->timestamp('collected_at');

            $table->timestamps();

            $table->unique(['source', 'external_reference'], 'compass_dependabot_security_alerts_reference_unique');
        });
    }
};
