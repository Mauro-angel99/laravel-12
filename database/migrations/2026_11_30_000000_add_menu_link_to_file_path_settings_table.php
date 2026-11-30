<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('file_path_settings', function (Blueprint $table) {
            $table->string('menu_link_name', 100)->nullable()->after('heat_replace');
            $table->string('menu_link_url', 500)->nullable()->after('menu_link_name');
        });
    }

    public function down(): void
    {
        Schema::table('file_path_settings', function (Blueprint $table) {
            $table->dropColumn(['menu_link_name', 'menu_link_url']);
        });
    }
};
