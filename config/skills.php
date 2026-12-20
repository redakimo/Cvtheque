<?php

/*
|--------------------------------------------------------------------------
| Catalogue des compétences
|--------------------------------------------------------------------------
| Chaque nom de compétence est ramené à une clé (minuscules, sans accents,
| sans espaces ni ponctuation sauf « # » et « + ») : « Tailwind CSS »,
| « TailwindCSS » et « tailwind-css » sont la même compétence.
|
| aliases : autres écritures => nom canonique.
| implies : une compétence en implique d'autres. Au matching, une compétence
|           impliquée compte pour une partie seulement (voir MatchingService)
|           et le rapport l'indique (« PHP, déduit de Laravel »).
*/

return [

    'aliases' => [
        'postgres' => 'PostgreSQL',
        'psql' => 'PostgreSQL',
        'node' => 'Node.js',
        'vue' => 'Vue.js',
        'reactjs' => 'React',
        'nextjs' => 'Next.js',
        'angularjs' => 'Angular',
        'js' => 'JavaScript',
        'ecmascript' => 'JavaScript',
        'ts' => 'TypeScript',
        'golang' => 'Go',
        'k8s' => 'Kubernetes',
        'dotnet' => '.NET',
        'aspnet' => '.NET',
        'csharp' => 'C#',
        'cpp' => 'C++',
        'spring' => 'Spring Boot',
        'tailwind' => 'TailwindCSS',
        'html' => 'HTML/CSS',
        'css' => 'HTML/CSS',
        'html5' => 'HTML/CSS',
        'css3' => 'HTML/CSS',
        'ml' => 'Machine Learning',
        'apprentissageautomatique' => 'Machine Learning',
        'dl' => 'Deep Learning',
        'amazonwebservices' => 'AWS',
        'googlecloud' => 'GCP',
        'googlecloudplatform' => 'GCP',
        'microsoftazure' => 'Azure',
        'mongo' => 'MongoDB',
        'elastic' => 'Elasticsearch',
        'rubyonrails' => 'Ruby on Rails',
        'rails' => 'Ruby on Rails',
        'powerbi' => 'Power BI',
        'cicd' => 'CI/CD',
        'integrationcontinue' => 'CI/CD',
        'projectmanagement' => 'Gestion de projet',
        'agile' => 'Scrum',
        'methodeagile' => 'Scrum',
        'methodesagiles' => 'Scrum',
        'swift' => 'iOS (Swift)',
        'kotlin' => 'Android (Kotlin)',
    ],

    'implies' => [
        'Laravel' => ['PHP'],
        'Symfony' => ['PHP'],
        'Django' => ['Python'],
        'Flask' => ['Python'],
        'PyTorch' => ['Python', 'Deep Learning'],
        'TensorFlow' => ['Python', 'Deep Learning'],
        'Deep Learning' => ['Machine Learning'],
        'Spring Boot' => ['Java'],
        'Ruby on Rails' => ['Ruby'],
        'React' => ['JavaScript'],
        'React Native' => ['React', 'JavaScript'],
        'Next.js' => ['React', 'JavaScript'],
        'Vue.js' => ['JavaScript'],
        'Angular' => ['TypeScript', 'JavaScript'],
        'Node.js' => ['JavaScript'],
        'TypeScript' => ['JavaScript'],
        'PostgreSQL' => ['SQL'],
        'MySQL' => ['SQL'],
        'Oracle' => ['SQL'],
        'TailwindCSS' => ['HTML/CSS'],
        'Bootstrap' => ['HTML/CSS'],
        'Kubernetes' => ['Docker'],
    ],


    /*
     * Noms ambigus dans le texte d'une annonce (« go », « r », « net » sont
     * des mots courants) : retenus seulement s'ils portent leur ponctuation
     * (« .NET »). « Golang » reste reconnu par son alias.
     */
    'ambiguous' => ['Go', 'R', 'C', '.NET'],
];
