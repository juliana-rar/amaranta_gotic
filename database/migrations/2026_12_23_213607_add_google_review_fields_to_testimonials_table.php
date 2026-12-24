<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')->nullable()->after('quote');
            $table->string('source', 30)->default('manual')->after('rating');
            $table->string('source_url')->nullable()->after('source');
            $table->string('author_avatar')->nullable()->after('source_url');
            $table->string('google_review_name')->nullable()->after('author_avatar');
            $table->boolean('is_visible')->default(true)->after('google_review_name');
            $table->timestamp('published_at')->nullable()->after('is_visible');
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->unique('google_review_name');
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropUnique(['google_review_name']);
            $table->dropColumn(['rating', 'source', 'source_url', 'author_avatar', 'google_review_name', 'is_visible', 'published_at']);
        });
    }
};
