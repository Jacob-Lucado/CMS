<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_online_samples')) {
            return;
        }

        Schema::create('website_online_samples', function (Blueprint $table) {
            $table->id();
            $table->timestamp('sampled_at')->index();
            $table->unsignedInteger('online');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_online_samples');
    }
};
