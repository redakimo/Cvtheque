<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobOfferSeeder extends Seeder
{
    public function run(): void
    {
        $offers = [
            [
                'title' => 'Développeur Laravel Senior',
                'contract_type' => 'cdi',
                'city' => 'Casablanca',
                'experience_level' => 'senior',
                'experience_years_min' => 4,
                'salary_min' => 18000,
                'salary_max' => 25000,
                'salary_visible' => true,
                'remote' => true,
                'remote_type' => 'hybrid',
                'is_urgent' => true,
                'description' => 'Nous recherchons un développeur Laravel Senior passionné pour rejoindre notre équipe dynamique. Vous travaillerez sur des projets innovants pour nos clients.',
                'category' => 'Informatique & Télécoms',
                'skills' => ['PHP', 'Laravel', 'PostgreSQL', 'Docker', 'Git'],
            ],
            [
                'title' => 'Data Scientist',
                'contract_type' => 'cdi',
                'city' => 'Rabat',
                'experience_level' => 'mid',
                'experience_years_min' => 2,
                'salary_min' => 15000,
                'salary_max' => 22000,
                'salary_visible' => true,
                'remote' => false,
                'remote_type' => 'on_site',
                'description' => 'Rejoignez notre équipe Data pour analyser et exploiter nos données clients. Vous développerez des modèles ML pour améliorer nos services.',
                'category' => 'Informatique & Télécoms',
                'skills' => ['Python', 'Machine Learning', 'TensorFlow', 'SQL'],
            ],
            [
                'title' => 'Chef de Projet IT',
                'contract_type' => 'cdi',
                'city' => 'Casablanca',
                'experience_level' => 'senior',
                'experience_years_min' => 5,
                'salary_min' => 22000,
                'salary_max' => 32000,
                'salary_visible' => false,
                'remote' => false,
                'remote_type' => 'on_site',
                'is_featured' => true,
                'description' => 'Nous cherchons un Chef de Projet IT expérimenté pour piloter des projets de transformation digitale.',
                'category' => 'Informatique & Télécoms',
                'skills' => ['Gestion de projet', 'Scrum', 'SQL'],
            ],
            [
                'title' => 'Développeur React / Node.js',
                'contract_type' => 'cdi',
                'city' => 'Marrakech',
                'experience_level' => 'junior',
                'experience_years_min' => 1,
                'salary_min' => 9000,
                'salary_max' => 14000,
                'salary_visible' => true,
                'remote' => true,
                'remote_type' => 'full_remote',
                'description' => 'Opportunité pour un développeur React/Node.js junior dans une startup innovante.',
                'category' => 'Informatique & Télécoms',
                'skills' => ['React', 'Node.js', 'JavaScript', 'MongoDB'],
            ],
            [
                'title' => 'Responsable Comptable',
                'contract_type' => 'cdi',
                'city' => 'Casablanca',
                'experience_level' => 'mid',
                'experience_years_min' => 3,
                'salary_min' => 12000,
                'salary_max' => 18000,
                'salary_visible' => false,
                'remote' => false,
                'remote_type' => 'on_site',
                'description' => 'Rejoignez notre département Finance en tant que Responsable Comptable.',
                'category' => 'Finance & Comptabilité',
                'skills' => ['Comptabilité', 'SAP'],
            ],
        ];

        $recruiters = Recruiter::with('company')->get();
        if ($recruiters->isEmpty()) {
            $this->command->warn('Aucun recruteur trouvé, offres non créées.');
            return;
        }

        foreach ($offers as $i => $offerData) {
            $recruiter = $recruiters[$i % $recruiters->count()];
            $category = JobCategory::where('name', $offerData['category'])->first();

            $offer = JobOffer::firstOrCreate(
                ['slug' => Str::slug($offerData['title']) . '-' . Str::random(6)],
                [
                    'recruiter_id' => $recruiter->id,
                    'company_id' => $recruiter->company_id,
                    'job_category_id' => $category?->id,
                    'title' => $offerData['title'],
                    'description' => $offerData['description'],
                    'contract_type' => $offerData['contract_type'],
                    'city' => $offerData['city'],
                    'country' => 'Maroc',
                    'experience_level' => $offerData['experience_level'],
                    'experience_years_min' => $offerData['experience_years_min'],
                    'salary_min' => $offerData['salary_min'],
                    'salary_max' => $offerData['salary_max'],
                    'salary_currency' => 'MAD',
                    'salary_visible' => $offerData['salary_visible'],
                    'remote' => $offerData['remote'],
                    'remote_type' => $offerData['remote_type'],
                    'is_urgent' => $offerData['is_urgent'] ?? false,
                    'is_featured' => $offerData['is_featured'] ?? false,
                    'status' => 'published',
                    'published_at' => now()->subDays(rand(1, 30)),
                    'expires_at' => now()->addDays(rand(30, 90)),
                    'positions' => rand(1, 3),
                ]
            );

            // Skills
            $skillsSync = [];
            foreach ($offerData['skills'] as $skillName) {
                $skill = Skill::firstOrCreate(['name' => $skillName], ['category' => 'Autre']);
                $skillsSync[$skill->id] = ['required' => true];
            }
            $offer->skills()->sync($skillsSync);
        }

        $this->command->info('✓ ' . count($offers) . ' offres d\'emploi créées');
    }
}
