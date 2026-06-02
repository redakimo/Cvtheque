<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        $name = fake()->company();
        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::random(4),
            'description' => fake()->paragraph(),
            'website' => fake()->url(),
            'email' => fake()->companyEmail(),
            'city' => fake('fr_MA')->city(),
            'country' => 'Maroc',
            'industry' => fake()->randomElement(['Informatique', 'Finance', 'Industrie', 'Commerce']),
            'size' => fake()->randomElement(['1-10', '11-50', '51-200', '201-500']),
            'status' => 'active',
            'is_verified' => true,
            'verified_at' => now(),
        ];
    }
}
