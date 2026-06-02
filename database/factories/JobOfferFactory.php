<?php

namespace Database\Factories;

use App\Models\JobOffer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class JobOfferFactory extends Factory
{
    protected $model = JobOffer::class;

    public function definition(): array
    {
        $title = fake()->jobTitle();
        return [
            'title' => $title,
            'slug' => Str::slug($title) . '-' . Str::random(6),
            'description' => fake()->paragraphs(3, true),
            'city' => fake('fr_MA')->city(),
            'country' => 'Maroc',
            'contract_type' => fake()->randomElement(['cdi', 'cdd', 'freelance', 'stage']),
            'experience_level' => fake()->randomElement(['junior', 'mid', 'senior', 'any']),
            'experience_years_min' => fake()->numberBetween(0, 5),
            'salary_min' => fake()->numberBetween(8000, 20000),
            'salary_max' => fake()->numberBetween(20000, 40000),
            'salary_currency' => 'MAD',
            'salary_visible' => fake()->boolean(),
            'remote' => fake()->boolean(),
            'remote_type' => fake()->randomElement(['on_site', 'hybrid', 'full_remote']),
            'status' => 'published',
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'expires_at' => now()->addDays(fake()->numberBetween(30, 90)),
            'positions' => fake()->numberBetween(1, 5),
            'is_urgent' => false,
            'is_featured' => false,
        ];
    }
}
