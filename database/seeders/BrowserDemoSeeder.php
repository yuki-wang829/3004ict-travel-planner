<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BrowserDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }
        User::firstOrCreate(['email' => 'demo@travel-planner.test'], ['name' => 'Demo Traveller', 'password' => Hash::make('TravelDemo-2026!')]);
    }
}
