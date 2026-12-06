<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->timestamps();
            $table->index('name');
            $table->index('phone');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        $existingClients = DB::table('reservations')
            ->select('customer_name', 'phone')
            ->distinct()
            ->orderBy('customer_name')
            ->get();

        foreach ($existingClients as $record) {
            $clientId = DB::table('clients')->insertGetId([
                'name' => $record->customer_name,
                'phone' => $record->phone,
                'email' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $query = DB::table('reservations')
                ->where('customer_name', $record->customer_name)
                ->whereNull('client_id');

            $record->phone === null
                ? $query->whereNull('phone')
                : $query->where('phone', $record->phone);

            $query->update(['client_id' => $clientId]);
        }
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropColumn('client_id');
        });

        Schema::dropIfExists('clients');
    }
};
