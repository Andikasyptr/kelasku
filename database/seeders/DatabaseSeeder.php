<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (env('GURU_EMAIL') && env('GURU_PASSWORD')) {
            User::firstOrCreate(
                ['email' => env('GURU_EMAIL')],
                ['name' => 'Pak Andika', 'password' => env('GURU_PASSWORD'), 'role' => 'guru']
            );
        }
    }
}
