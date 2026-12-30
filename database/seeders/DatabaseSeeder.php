<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => config('auth.jobhunter.email')],
            [
                'name' => config('auth.jobhunter.name'),
                'password' => Hash::make((string) config('auth.jobhunter.password')),
            ],
        );
    }
}
