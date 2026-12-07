<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\AdminRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Administrador Amaranta',
            'email' => 'admin@amaranta.local',
            'password' => Hash::make(env('ADMIN_PASSWORD', 'admin1234')),
        ]);
        $user->forceFill(['admin_role_id' => AdminRole::where('slug', 'admin')->value('id')])->save();
    }
}
