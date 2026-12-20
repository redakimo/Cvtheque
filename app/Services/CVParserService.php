<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Extraction du texte d'un CV (PDF, DOCX) et analyse par mots-clés.
 *
 * L'analyse par mots-clés est le mode de secours de l'analyse par IA
 * (AiCvExtractor) : les deux renvoient le même format, décrit dans
 * CvExtraction::empty().
 */
class CVParserService
{
    public const SUPPORTED_MIME_TYPES = [
        'application/pdf',
        'application/x-pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    private const TECH_KEYWORDS = [
        'PHP', 'Laravel', 'Symfony', 'Python', 'Django', 'Flask', 'JavaScript', 'TypeScript',
        'React', 'Vue.js', 'Angular', 'Node.js', 'Java', 'Spring', 'C#', '.NET', 'C++', 'Go',
        'Rust', 'SQL', 'MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'Elasticsearch',
        'Docker', 'Kubernetes', 'AWS', 'Azure', 'GCP', 'Linux', 'Git',
        'HTML', 'CSS', 'Tailwind CSS', 'Bootstrap', 'Sass',
        'REST', 'GraphQL', 'Microservices',
        'Machine Learning', 'Deep Learning', 'TensorFlow', 'PyTorch',
    ];

    /** Variantes reconnues (comparées sans accents ni casse) => nom canonique */
    private const SKILL_ALIASES = [
        'vue' => 'Vue.js', 'vuejs' => 'Vue.js', 'node' => 'Node.js', 'nodejs' => 'Node.js',
        'postgres' => 'PostgreSQL', 'tailwind' => 'Tailwind CSS', 'tailwindcss' => 'Tailwind CSS',
        'golang' => 'Go', 'k8s' => 'Kubernetes',
    ];

    private const LANGUAGES = [
        'Arabe' => ['arabe', 'arabic'],
        'Français' => ['francais', 'french'],
        'Anglais' => ['anglais', 'english'],
        'Espagnol' => ['espagnol', 'spanish'],
        'Allemand' => ['allemand', 'german'],
        'Amazigh' => ['amazigh', 'tamazight', 'berbere'],
    ];

    /**
     * Type réel d'un fichier CV d'après son contenu, ou null s'il n'est pas pris en charge.
     *
     * Un DOCX est une archive ZIP : selon l'outil qui l'a produit (Google Docs,
     * convertisseurs…), fileinfo le classe parfois en « application/zip ». On
     * vérifie donc la présence de word/document.xml plutôt que de s'y fier.
     */
    public static function detectMimeType(string $path): ?string
    {
        $handle = @fopen($path, 'rb');
        $head = $handle ? (string) fread($handle, 5) : '';
        if ($handle) {
            fclose($handle);
        }

        if (str_starts_with($head, '%PDF-')) {
            return 'application/pdf';
        }

        if (str_starts_with($head, "PK\x03\x04")) {
            $zip = new \ZipArchive();
            if ($zip->open($path) === true) {
                $isDocx = $zip->locateName('word/document.xml') !== false;
                $zip->close();
                if ($isDocx) {
                    return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                }
            }
        }

        return null;
    }

    /**
     * Texte brut d'un fichier CV.
     *
     * @throws \InvalidArgumentException format non pris en charge
     * @throws \RuntimeException texte illisible (PDF scanné, fichier corrompu…)
     */
    public function extractText(string $path, string $mimeType): string
    {
        $text = match (true) {
            in_array($mimeType, ['application/pdf', 'application/x-pdf'], true) => $this->pdfText($path),
            $mimeType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => $this->docxText($path),
            default => throw new \InvalidArgumentException("Format de fichier non pris en charge : {$mimeType}"),
        };

        $text = trim(preg_replace("/[ \t]+/u", ' ', $text) ?? '');
        if (mb_strlen($text) < 50) {
            throw new \RuntimeException('Aucun texte exploitable dans ce fichier (PDF scanné ?).');
        }

        return $text;
    }

    /** Analyse par mots-clés, au format commun (CvExtraction::empty()). */
    public function extractWithKeywords(string $text): array
    {
        $result = CvExtraction::empty();
        $result['contact'] = [
            'name' => $this->extractName($text),
            'email' => $this->extractEmail($text),
            'phone' => $this->extractPhone($text),
            'linkedin' => $this->extractLinkedIn($text),
        ];
        $result['skills'] = array_map(fn ($name) => ['name' => $name, 'level' => null, 'evidence' => null], $this->extractSkills($text));
        $result['languages'] = $this->extractLanguages($text);
        $result['educations'] = $this->extractEducations($text);

        return CvExtraction::normalize($result);
    }

    private function pdfText(string $path): string
    {
        $output = [];
        $code = 1;
        exec('pdftotext -layout -enc UTF-8 '.escapeshellarg($path).' - 2>/dev/null', $output, $code);

        if ($code !== 0) {
            throw new \RuntimeException('Lecture du PDF impossible (pdftotext indisponible ou fichier invalide).');
        }

        return implode("\n", $output);
    }

    private function docxText(string $path): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Document Word illisible.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! $xml) {
            throw new \RuntimeException('Document Word sans contenu.');
        }

        $xml = str_replace(['</w:p>', '</w:tr>', '<w:tab/>', '<w:br/>'], ["\n", "\n", "\t", "\n"], $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function extractEmail(string $text): ?string
    {
        preg_match('/[\w.%+\-]+@[\w.\-]+\.[a-zA-Z]{2,}/u', $text, $matches);

        return $matches[0] ?? null;
    }

    private function extractPhone(string $text): ?string
    {
        preg_match('/(?:\+212|0)[\s\-.]?[5-7](?:[\s\-.]?\d{2}){4}/', $text, $matches);

        return isset($matches[0]) ? trim($matches[0]) : null;
    }

    private function extractName(string $text): ?string
    {
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            return mb_strlen($line) < 60 && preg_match('/^[\p{L}\s\'\-]+$/u', $line) ? $line : null;
        }

        return null;
    }

    private function extractLinkedIn(string $text): ?string
    {
        preg_match('/linkedin\.com\/in\/[a-zA-Z0-9\-_%]+/i', $text, $matches);

        return isset($matches[0]) ? "https://{$matches[0]}" : null;
    }

    /** Compétences cherchées en mots entiers : « Java » n'est plus trouvé dans « JavaScript ». */
    private function extractSkills(string $text): array
    {
        $found = [];

        foreach (self::TECH_KEYWORDS as $skill) {
            if ($this->containsTerm($text, $skill)) {
                $found[] = $skill;
            }
        }

        foreach (self::SKILL_ALIASES as $alias => $canonical) {
            if ($this->containsTerm($text, $alias)) {
                $found[] = $canonical;
            }
        }

        return array_values(array_unique($found));
    }

    /** Terme entier, insensible à la casse ; « C# », « .NET » et « C++ » restent reconnus. */
    private function containsTerm(string $text, string $term): bool
    {
        $pattern = '/(?<![\p{L}\p{N}_+#.])'.preg_quote($term, '/').'(?![\p{L}\p{N}_+#])/iu';

        return (bool) preg_match($pattern, $text);
    }

    private function extractLanguages(string $text): array
    {
        $plain = Str::lower(Str::ascii($text));
        $found = [];

        foreach (self::LANGUAGES as $name => $variants) {
            foreach ($variants as $variant) {
                if (preg_match('/\b'.preg_quote($variant, '/').'\b/', $plain)) {
                    // Le niveau n'est pas fiable par mots-clés : le candidat le précise ensuite
                    $found[] = ['name' => $name, 'level' => null];
                    break;
                }
            }
        }

        return $found;
    }

    private function extractEducations(string $text): array
    {
        preg_match_all('/((?:19|20)\d{2})\s*[-–]\s*((?:19|20)\d{2}|présent|present|aujourd\'hui)\s+([^\n]{10,120})/iu', $text, $matches, PREG_SET_ORDER);

        $educations = [];
        foreach (array_slice($matches, 0, 5) as $match) {
            $educations[] = [
                'school' => trim($match[3]),
                'degree' => null,
                'field_of_study' => null,
                'start_year' => (int) $match[1],
                'end_year' => is_numeric($match[2]) ? (int) $match[2] : null,
            ];
        }

        return $educations;
    }
}
