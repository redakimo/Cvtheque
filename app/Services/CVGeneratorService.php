<?php

namespace App\Services;

use App\Models\Candidate;
use Barryvdh\DomPDF\Facade\Pdf;

class CVGeneratorService
{
    private const TEMPLATES = ['modern', 'classic', 'professional'];

    public function generate(Candidate $candidate, string $template = 'modern', string $lang = 'fr'): string
    {
        if (!in_array($template, self::TEMPLATES)) {
            $template = 'modern';
        }

        $data = $this->prepareData($candidate, $lang);
        $view = "cv.templates.{$template}";
        if (!view()->exists($view)) {
            // Seul le modèle « modern » existe pour l'instant
            $view = 'cv.templates.modern';
        }

        $pdf = Pdf::loadView($view, $data)
            ->setPaper('A4')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                // Pas de ressources distantes : les images sont intégrées en data URI
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ]);

        return $pdf->output();
    }

    private function prepareData(Candidate $candidate, string $lang): array
    {
        return [
            'candidate' => $candidate,
            'user' => $candidate->user,
            'educations' => $candidate->educations,
            'experiences' => $candidate->experiences,
            'skills' => $candidate->skills,
            'languages' => $candidate->languages,
            'certifications' => $candidate->certifications,
            'projects' => $candidate->projects,
            'lang' => $lang,
        ];
    }
}
