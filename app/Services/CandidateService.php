<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Cv;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CandidateService
{
    public function __construct(
        private readonly ElasticsearchService $elasticsearch,
        private readonly CVGeneratorService $cvGenerator,
    ) {}

    public function updateProfile(Candidate $candidate, array $data): Candidate
    {
        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $data['photo'] = $this->uploadPhoto($candidate, $data['photo']);
        }

        $candidate->update($data);

        return $this->refreshProfile($candidate);
    }

    /**
     * Après toute modification du profil ou du parcours : taux de complétion
     * recalculé et fiche réindexée pour la recherche.
     */
    public function refreshProfile(Candidate $candidate): Candidate
    {
        $candidate->profile_completion = $candidate->calculateCompletionPercentage();
        $candidate->profile_completed = $candidate->profile_completion >= 80;
        $candidate->save();

        $this->elasticsearch->indexCandidate($candidate);

        return $candidate->fresh();
    }

    public function uploadPhoto(Candidate $candidate, UploadedFile $file): string
    {
        if ($candidate->photo) {
            Storage::disk('minio')->delete($candidate->photo);
        }
        $path = Storage::disk('minio')->putFile("candidates/{$candidate->id}/photos", $file);
        if ($path === false) {
            throw new \RuntimeException("Échec de l'envoi de la photo vers le stockage.");
        }

        $candidate->update(['photo' => $path]);

        return $path;
    }

    public function uploadDocument(Candidate $candidate, UploadedFile $file, string $name, string $type = 'other'): \App\Models\Document
    {
        $path = Storage::disk('minio')->putFile("candidates/{$candidate->id}/documents", $file);

        return $candidate->documents()->create([
            'name' => $name,
            'type' => $type,
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }

    public function generateCv(Candidate $candidate, string $template = 'modern', string $lang = 'fr'): Cv
    {
        $candidate->loadMissing([
            'user', 'educations', 'experiences', 'skills',
            'languages', 'certifications', 'projects',
        ]);

        $pdf = $this->cvGenerator->generate($candidate, $template, $lang);
        $path = "candidates/{$candidate->id}/cvs/{$template}_{$lang}_" . now()->timestamp . ".pdf";

        Storage::disk('minio')->put($path, $pdf);

        $cv = $candidate->cvs()->create([
            'title' => "CV {$template} - " . $candidate->user->full_name,
            'template' => $template,
            'language' => $lang,
            'file_path' => $path,
            'is_primary' => !$candidate->cvs()->where('is_primary', true)->exists(),
            'generated_at' => now(),
        ]);

        return $cv;
    }

    public function syncSkills(Candidate $candidate, array $skills, bool $detach = true): void
    {
        $syncData = [];
        foreach ($skills as $skill) {
            $skillModel = \App\Support\SkillCatalog::resolve($skill['name'], ['category' => $skill['category'] ?? null]);
            $syncData[$skillModel->id] = [
                'level' => $skill['level'] ?? 'intermediate',
                'years' => $skill['years'] ?? null,
            ];
        }

        $detach
            ? $candidate->skills()->sync($syncData)
            : $candidate->skills()->syncWithoutDetaching($syncData);
        $this->elasticsearch->indexCandidate($candidate);
    }
}
