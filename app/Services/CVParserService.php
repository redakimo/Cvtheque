<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class CVParserService
{
    public function parse(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $content = match(true) {
            in_array($mime, ['application/pdf', 'application/x-pdf']) => $this->parsePdf($file),
            in_array($mime, ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                => $this->parseDocx($file),
            default => throw new \InvalidArgumentException("Format de fichier non supporté: {$mime}"),
        };

        return $this->extract($content);
    }

    private function parsePdf(UploadedFile $file): string
    {
        // Use pdftotext if available, otherwise return empty
        $tmpPath = $file->getRealPath();
        if (function_exists('exec')) {
            $output = [];
            exec("pdftotext -layout {$tmpPath} -", $output, $code);
            if ($code === 0) {
                return implode("\n", $output);
            }
        }
        return file_get_contents($tmpPath);
    }

    private function parseDocx(UploadedFile $file): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            return '';
        }

        $content = '';
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml) {
            $content = strip_tags(str_replace(['</w:p>', '</w:tr>'], ["\n", "\n"], $xml));
        }

        return $content;
    }

    private function extract(string $text): array
    {
        return [
            'name' => $this->extractName($text),
            'email' => $this->extractEmail($text),
            'phone' => $this->extractPhone($text),
            'linkedin' => $this->extractLinkedIn($text),
            'skills' => $this->extractSkills($text),
            'educations' => $this->extractEducations($text),
            'experiences' => $this->extractExperiences($text),
            'languages' => $this->extractLanguages($text),
            'raw_text' => $text,
        ];
    }

    private function extractEmail(string $text): ?string
    {
        preg_match('/[\w._%+\-]+@[\w.\-]+\.[a-zA-Z]{2,}/', $text, $matches);
        return $matches[0] ?? null;
    }

    private function extractPhone(string $text): ?string
    {
        preg_match('/(?:\+212|0)([\s\-.]?\d{2}){4}/', $text, $matches);
        return $matches[0] ?? null;
    }

    private function extractName(string $text): ?string
    {
        $lines = array_filter(explode("\n", trim($text)));
        $firstLine = array_shift($lines);
        if ($firstLine && strlen($firstLine) < 60 && preg_match('/^[A-Za-zÀ-ÿ\s\-]+$/', trim($firstLine))) {
            return trim($firstLine);
        }
        return null;
    }

    private function extractLinkedIn(string $text): ?string
    {
        preg_match('/linkedin\.com\/in\/([a-zA-Z0-9\-]+)/', $text, $matches);
        return isset($matches[0]) ? "https://{$matches[0]}" : null;
    }

    private function extractSkills(string $text): array
    {
        $techKeywords = [
            'PHP', 'Laravel', 'Python', 'Django', 'JavaScript', 'TypeScript', 'React', 'Vue',
            'Angular', 'Node.js', 'Java', 'Spring', 'C#', '.NET', 'C++', 'Go', 'Rust',
            'SQL', 'MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'Elasticsearch',
            'Docker', 'Kubernetes', 'AWS', 'Azure', 'GCP', 'Linux', 'Git',
            'HTML', 'CSS', 'TailwindCSS', 'Bootstrap', 'Sass',
            'REST', 'GraphQL', 'API', 'Microservices',
            'Machine Learning', 'Deep Learning', 'TensorFlow', 'PyTorch',
        ];

        $found = [];
        foreach ($techKeywords as $skill) {
            if (stripos($text, $skill) !== false) {
                $found[] = $skill;
            }
        }

        return array_unique($found);
    }

    private function extractLanguages(string $text): array
    {
        $langPatterns = [
            'Arabe' => 'natif|native|maternelle',
            'Français' => 'français|french|courant|bilingue',
            'Anglais' => 'anglais|english|courant',
            'Espagnol' => 'espagnol|spanish',
            'Allemand' => 'allemand|german',
        ];

        $found = [];
        foreach ($langPatterns as $lang => $pattern) {
            if (stripos($text, $lang) !== false) {
                $found[] = ['name' => $lang, 'level' => 'b2'];
            }
        }

        return $found;
    }

    private function extractEducations(string $text): array
    {
        $educations = [];
        $patterns = [
            '/(\d{4})\s*[-–]\s*(\d{4}|présent|present)\s+([^\n]{10,80})/im',
        ];

        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (isset($match[1], $match[3])) {
                    $educations[] = [
                        'start_year' => (int) $match[1],
                        'end_year' => is_numeric($match[2]) ? (int) $match[2] : null,
                        'school' => trim($match[3]),
                    ];
                }
            }
        }

        return array_slice($educations, 0, 5);
    }

    private function extractExperiences(string $text): array
    {
        return [];
    }
}
