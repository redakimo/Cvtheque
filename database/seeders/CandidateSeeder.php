<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CandidateSeeder extends Seeder
{
    public function run(): void
    {
        $candidates = [
            ['first_name' => 'Youssef', 'last_name' => 'Benali', 'email' => 'youssef@example.com',
             'headline' => 'Développeur Full Stack Laravel / Vue.js', 'city' => 'Casablanca',
             'availability' => 'immediate', 'contract_type' => 'cdi', 'salary_min' => 12000, 'salary_max' => 18000,
             'skills' => ['PHP', 'Laravel', 'Vue.js', 'PostgreSQL', 'Docker']],

            ['first_name' => 'Fatima', 'last_name' => 'Zahra', 'email' => 'fatima@example.com',
             'headline' => 'Data Scientist Python / Machine Learning', 'city' => 'Rabat',
             'availability' => '1_month', 'contract_type' => 'cdi', 'salary_min' => 15000, 'salary_max' => 22000,
             'skills' => ['Python', 'Machine Learning', 'TensorFlow', 'SQL', 'Data Analysis']],

            ['first_name' => 'Mehdi', 'last_name' => 'Alaoui', 'email' => 'mehdi@example.com',
             'headline' => 'DevOps Engineer - Docker / Kubernetes', 'city' => 'Casablanca',
             'availability' => 'immediate', 'contract_type' => 'cdi', 'salary_min' => 20000, 'salary_max' => 30000,
             'skills' => ['Docker', 'Kubernetes', 'AWS', 'Linux', 'CI/CD']],

            ['first_name' => 'Sara', 'last_name' => 'Benkirane', 'email' => 'sara@example.com',
             'headline' => 'Développeuse React / Node.js', 'city' => 'Marrakech',
             'availability' => '2_months', 'contract_type' => 'any', 'salary_min' => 10000, 'salary_max' => 15000,
             'skills' => ['React', 'Node.js', 'JavaScript', 'MongoDB', 'Git']],

            ['first_name' => 'Omar', 'last_name' => 'Idrissi', 'email' => 'omar@example.com',
             'headline' => 'Chef de projet IT - Scrum Master', 'city' => 'Casablanca',
             'availability' => '1_month', 'contract_type' => 'cdi', 'salary_min' => 18000, 'salary_max' => 25000,
             'skills' => ['Gestion de projet', 'Scrum', 'SQL', 'Power BI']],
        ];

        foreach ($candidates as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => "{$data['first_name']} {$data['last_name']}",
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'password' => Hash::make('Candidate@12345'),
                    'role' => 'candidate',
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'gdpr_consent' => true,
                    'gdpr_consent_at' => now(),
                ]
            );
            $user->assignRole('candidate');

            $candidate = $user->candidate ?? Candidate::create([
                'user_id' => $user->id,
                'headline' => $data['headline'],
                'city' => $data['city'],
                'country' => 'Maroc',
                'availability' => $data['availability'],
                'contract_type' => $data['contract_type'],
                'salary_min' => $data['salary_min'],
                'salary_max' => $data['salary_max'],
                'salary_currency' => 'MAD',
                'privacy_level' => 'public',
                // Comptes de démonstration (fictifs) : analysables par l'assistant recrutement
                'ai_assistant_consent' => true,
                'profile_completion' => 75,
            ]);

            // Compétences
            $skillsSync = [];
            foreach ($data['skills'] as $skillName) {
                $skill = \App\Support\SkillCatalog::resolve($skillName, ['category' => 'Autre']);
                $skillsSync[$skill->id] = ['level' => 'advanced', 'years' => rand(2, 6)];
            }
            $candidate->skills()->sync($skillsSync);

            // Expérience fictive
            $candidate->experiences()->firstOrCreate(
                ['company_name' => 'Entreprise Précédente', 'position' => 'Développeur'],
                [
                    'description' => 'Travail sur divers projets clients.',
                    'start_date' => now()->subYears(3),
                    'end_date' => now()->subMonths(6),
                    'current' => false,
                ]
            );
        }

        $this->command->info('✓ ' . count($candidates) . ' candidats créés');
    }
}
