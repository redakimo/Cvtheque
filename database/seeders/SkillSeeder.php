<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            // Développement web
            ['name' => 'PHP', 'category' => 'Backend'],
            ['name' => 'Laravel', 'category' => 'Backend'],
            ['name' => 'Python', 'category' => 'Backend'],
            ['name' => 'Django', 'category' => 'Backend'],
            ['name' => 'Node.js', 'category' => 'Backend'],
            ['name' => 'Java', 'category' => 'Backend'],
            ['name' => 'Spring Boot', 'category' => 'Backend'],
            ['name' => 'C#', 'category' => 'Backend'],
            ['name' => '.NET', 'category' => 'Backend'],
            ['name' => 'Go', 'category' => 'Backend'],
            ['name' => 'Ruby on Rails', 'category' => 'Backend'],

            // Frontend
            ['name' => 'JavaScript', 'category' => 'Frontend'],
            ['name' => 'TypeScript', 'category' => 'Frontend'],
            ['name' => 'React', 'category' => 'Frontend'],
            ['name' => 'Vue.js', 'category' => 'Frontend'],
            ['name' => 'Angular', 'category' => 'Frontend'],
            ['name' => 'HTML/CSS', 'category' => 'Frontend'],
            ['name' => 'TailwindCSS', 'category' => 'Frontend'],
            ['name' => 'Bootstrap', 'category' => 'Frontend'],

            // Mobile
            ['name' => 'React Native', 'category' => 'Mobile'],
            ['name' => 'Flutter', 'category' => 'Mobile'],
            ['name' => 'iOS (Swift)', 'category' => 'Mobile'],
            ['name' => 'Android (Kotlin)', 'category' => 'Mobile'],

            // Base de données
            ['name' => 'PostgreSQL', 'category' => 'Base de données'],
            ['name' => 'MySQL', 'category' => 'Base de données'],
            ['name' => 'MongoDB', 'category' => 'Base de données'],
            ['name' => 'Redis', 'category' => 'Base de données'],
            ['name' => 'Elasticsearch', 'category' => 'Base de données'],
            ['name' => 'Oracle', 'category' => 'Base de données'],

            // DevOps
            ['name' => 'Docker', 'category' => 'DevOps'],
            ['name' => 'Kubernetes', 'category' => 'DevOps'],
            ['name' => 'CI/CD', 'category' => 'DevOps'],
            ['name' => 'AWS', 'category' => 'Cloud'],
            ['name' => 'Azure', 'category' => 'Cloud'],
            ['name' => 'GCP', 'category' => 'Cloud'],
            ['name' => 'Linux', 'category' => 'DevOps'],
            ['name' => 'Git', 'category' => 'DevOps'],

            // Data / IA
            ['name' => 'Machine Learning', 'category' => 'Data & IA'],
            ['name' => 'Deep Learning', 'category' => 'Data & IA'],
            ['name' => 'TensorFlow', 'category' => 'Data & IA'],
            ['name' => 'PyTorch', 'category' => 'Data & IA'],
            ['name' => 'Data Analysis', 'category' => 'Data & IA'],
            ['name' => 'SQL', 'category' => 'Data & IA'],
            ['name' => 'Power BI', 'category' => 'Data & IA'],
            ['name' => 'Tableau', 'category' => 'Data & IA'],

            // Gestion
            ['name' => 'Gestion de projet', 'category' => 'Management'],
            ['name' => 'Scrum', 'category' => 'Management'],
            ['name' => 'SAP', 'category' => 'ERP'],
            ['name' => 'Salesforce', 'category' => 'CRM'],
            ['name' => 'Marketing Digital', 'category' => 'Marketing'],
            ['name' => 'SEO/SEA', 'category' => 'Marketing'],
            ['name' => 'Comptabilité', 'category' => 'Finance'],
        ];

        foreach ($skills as $skill) {
            Skill::firstOrCreate(['name' => $skill['name']], $skill);
        }

        $this->command->info('✓ ' . count($skills) . ' compétences créées');
    }
}
