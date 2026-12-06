<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->index(['date', 'time'], 'reservations_date_time_index');
            $table->index(['client_id', 'date', 'time'], 'reservations_client_history_index');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('reservations_date_time_index');
            $table->dropIndex('reservations_client_history_index');
        });
    }
};
