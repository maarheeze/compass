<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compass_required_server_monitors', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('server_id')
                ->constrained('compass_servers')
                ->cascadeOnDelete();

            $table->string('type');
            $table->string('operator');
            $table->float('threshold');

            $table->timestamps();
        });
    }
};
