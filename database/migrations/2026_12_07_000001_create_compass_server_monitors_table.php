<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compass_server_monitors', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('server_id')
                ->constrained('compass_servers')
                ->cascadeOnDelete();

            $table->string('external_id');
            $table->string('type');
            $table->string('operator');
            $table->float('threshold');
            $table->string('state');
            $table->timestamp('state_changed_at')->nullable();

            $table->timestamps();

            $table->unique(['server_id', 'external_id']);
        });
    }
};
