<?php

namespace Database\Factories;

use App\Models\Candidate;
use Illuminate\Database\Eloquent\Factories\Factory;

class CandidateFactory extends Factory
{
    protected $model = Candidate::class;

    public function definition(): array
    {
        return [
            'headline' => fake()->jobTitle(),
            'summary' => fake('fr_MA')->paragraph(),
            'city' => fake('fr_MA')->city(),
            'country' => 'Maroc',
            'phone' => '+212' . fake()->numerify('#########'),
            'availability' => fake()->randomElement(['immediate', '1_month', '2_months', '3_months']),
            'contract_type' => fake()->randomElement(['cdi', 'cdd', 'freelance', 'any']),
            'salary_min' => fake()->numberBetween(8000, 20000),
            'salary_max' => fake()->numberBetween(20000, 40000),
            'salary_currency' => 'MAD',
            'open_to_relocation' => fake()->boolean(),
            'remote_work' => fake()->boolean(),
            'privacy_level' => fake()->randomElement(['public', 'restricted', 'public']),
            'profile_completion' => fake()->numberBetween(40, 100),
        ];
    }
}
