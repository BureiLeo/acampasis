<?php

namespace Database\Seeders;

use App\Models\Camp;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class RegistrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $camp = Camp::firstOrFail();
        Registration::factory()->count(3)->create(['camp_id' => $camp->id, 'user_id' => User::firstOrFail()->id]);
    }
}
