<?php

namespace Database\Factories;

use App\Models\Recruiter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RecruiterFactory extends Factory
{
    protected $model = Recruiter::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->recruiter(),
            'position' => fake()->jobTitle(),
            'department' => fake()->randomElement(['RH', 'IT', 'Finance', 'Operations']),
            'is_owner' => false,
            'can_publish' => true,
        ];
    }
}
