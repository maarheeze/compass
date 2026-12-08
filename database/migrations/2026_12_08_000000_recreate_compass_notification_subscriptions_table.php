<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::drop('compass_notification_subscriptions');

        Schema::create('compass_notification_subscriptions', static function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('user_id')
                ->constrained('compass_users')
                ->cascadeOnDelete();

            $table->string('channel');
            $table->string('level');

            $table->timestamps();

            $table->unique(['user_id', 'channel']);
        });
    }
};
