<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->timestamp('seen_at')->nullable()->after('contact_count');
        });

        // Las reservas existentes en el momento del despliegue no son "nuevas":
        // se marcan como vistas para que el contador de notificaciones arranque a cero.
        DB::table('reservations')->whereNull('seen_at')->update(['seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('seen_at');
        });
    }
};
