<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Recruiter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            ['name' => 'TechMaroc Solutions', 'industry' => 'Informatique', 'city' => 'Casablanca', 'size' => '51-200'],
            ['name' => 'Atlas Digital', 'industry' => 'Conseil IT', 'city' => 'Rabat', 'size' => '11-50'],
            ['name' => 'Maroc Telecom Group', 'industry' => 'Télécommunications', 'city' => 'Casablanca', 'size' => '1000+'],
            ['name' => 'Crédit du Maroc', 'industry' => 'Finance', 'city' => 'Casablanca', 'size' => '501-1000'],
            ['name' => 'OCP Group', 'industry' => 'Industrie', 'city' => 'Khouribga', 'size' => '1000+'],
        ];

        foreach ($companies as $i => $companyData) {
            $company = Company::firstOrCreate(
                ['slug' => Str::slug($companyData['name'])],
                array_merge($companyData, [
                    'country' => 'Maroc',
                    'status' => 'active',
                    'is_verified' => true,
                    'verified_at' => now(),
                    'description' => "Description de {$companyData['name']}",
                ])
            );

            $recruiterEmail = 'recruteur' . ($i + 1) . '@cvtheque.ma';
            $recruiterUser = User::firstOrCreate(
                ['email' => $recruiterEmail],
                [
                    'name' => "Recruteur {$companyData['name']}",
                    'first_name' => 'Recruteur',
                    'last_name' => $i + 1,
                    'password' => Hash::make('Recruiter@12345'),
                    'role' => 'recruiter',
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'gdpr_consent' => true,
                    'gdpr_consent_at' => now(),
                ]
            );
            $recruiterUser->assignRole('recruiter');

            if (!$recruiterUser->recruiter) {
                Recruiter::create([
                    'user_id' => $recruiterUser->id,
                    'company_id' => $company->id,
                    'position' => 'Responsable RH',
                    'is_owner' => true,
                    'can_publish' => true,
                ]);
            }
        }

        $this->command->info('✓ ' . count($companies) . ' entreprises et recruteurs créés');
    }
}
