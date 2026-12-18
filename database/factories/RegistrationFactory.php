<?php

namespace Database\Factories;

use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'submission' => fake()->uuid(),
            'profile' => 'campista',
            'name' => fake()->name(),
            'details' => ['birth_date' => '2000-01-01', 'phone' => '11999999999'],
        ];
    }
}
