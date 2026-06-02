<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Informatique & Télécoms', 'icon' => 'computer-desktop'],
            ['name' => 'Finance & Comptabilité', 'icon' => 'banknotes'],
            ['name' => 'Marketing & Communication', 'icon' => 'megaphone'],
            ['name' => 'Ressources Humaines', 'icon' => 'users'],
            ['name' => 'Commerce & Vente', 'icon' => 'shopping-bag'],
            ['name' => 'Juridique & Droit', 'icon' => 'scale'],
            ['name' => 'Ingénierie & Industrie', 'icon' => 'wrench-screwdriver'],
            ['name' => 'Santé & Médical', 'icon' => 'heart'],
            ['name' => 'Éducation & Formation', 'icon' => 'academic-cap'],
            ['name' => 'Transport & Logistique', 'icon' => 'truck'],
            ['name' => 'Tourisme & Hôtellerie', 'icon' => 'building-office'],
            ['name' => 'Architecture & BTP', 'icon' => 'home'],
            ['name' => 'Arts & Médias', 'icon' => 'paint-brush'],
            ['name' => 'Agriculture & Environnement', 'icon' => 'sun'],
            ['name' => 'Télémarketing & Call Center', 'icon' => 'phone'],
        ];

        foreach ($categories as $i => $category) {
            JobCategory::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                array_merge($category, ['order' => $i + 1, 'active' => true])
            );
        }

        $this->command->info('✓ ' . count($categories) . ' catégories créées');
    }
}
