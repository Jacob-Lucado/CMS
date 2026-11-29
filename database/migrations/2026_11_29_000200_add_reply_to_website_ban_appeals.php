<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_ban_appeals') && ! Schema::hasColumn('website_ban_appeals', 'reply')) {
            Schema::table('website_ban_appeals', function (Blueprint $table) {
                $table->text('reply')->nullable()->after('staff_note');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('website_ban_appeals', 'reply')) {
            Schema::table('website_ban_appeals', fn (Blueprint $table) => $table->dropColumn('reply'));
        }
    }
};
