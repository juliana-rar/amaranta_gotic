<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_contents', function (Blueprint $table) {
            $table->float('google_rating', 2, 1)->nullable()->after('google_maps_url');
            $table->unsignedInteger('google_rating_count')->nullable()->after('google_rating');
        });
    }

    public function down(): void
    {
        Schema::table('site_contents', function (Blueprint $table) {
            $table->dropColumn(['google_rating', 'google_rating_count']);
        });
    }
};
