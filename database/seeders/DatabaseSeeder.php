<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@vizite.test'],
            ['name' => 'Administrator', 'password' => 'password', 'role' => UserRole::Admin]
        );

        // Date de test (șterge linia de mai jos în producție)
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
