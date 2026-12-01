<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_guest_accounts')) {
            return;
        }

        // One row per guest player. The game server plugin reads it too, to count down the visit in the hotel.
        Schema::create('website_guest_accounts', function (Blueprint $table) {
            $table->integer('user_id')->primary();
            $table->string('ip_address', 45)->index();
            $table->char('resume_token', 64)->unique();
            // Unix seconds, so the game server reads the same moment whatever time zone its connection uses.
            $table->unsignedInteger('expires_at')->index();
            $table->unsignedInteger('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_guest_accounts');
    }
};
