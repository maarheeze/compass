<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compass_site_endpoint_checks', static function (Blueprint $table): void {
            $table->string('connection_failure')->nullable();
        });
    }
};
