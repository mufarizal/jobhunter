<?php

namespace Database\Seeders;

use App\Models\SearchKeyword;
use App\Models\SearchLocation;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => config('auth.jobhunter.email')],
            [
                'name' => config('auth.jobhunter.name'),
                'password' => Hash::make((string) config('auth.jobhunter.password')),
            ],
        );

        UserPreference::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'work_preferences' => ['Onsite', 'Hybrid', 'Remote'],
                'default_interval_hours' => 6,
                'locale' => 'id',
            ],
        );

        foreach ([
            'Operator Produksi',
            'PHP Developer',
            'Laravel Developer',
            'IT Support',
            'IT Support Application',
            'JavaScript Developer',
            'Web Developer',
            'Programmer',
        ] as $keyword) {
            SearchKeyword::query()->firstOrCreate([
                'user_id' => $user->id,
                'keyword' => $keyword,
            ], ['is_active' => true]);
        }

        foreach (['Cikarang', 'Bekasi', 'Karawang', 'Jakarta', 'Remote'] as $location) {
            SearchLocation::query()->firstOrCreate([
                'user_id' => $user->id,
                'location' => $location,
            ], ['is_active' => true]);
        }
    }
}
