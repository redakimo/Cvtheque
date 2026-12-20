<?php

namespace App\Console\Commands;

use App\Support\SkillCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;
use ZipArchive;

/**
 * Prépare la skill « Saw Recruitment » pour Agensi (agensi/saw-recruitment) :
 * régénère la taxonomie des compétences depuis config/skills.php, puis crée
 * le zip attendu (un dossier racine contenant SKILL.md, fichiers texte
 * uniquement).
 */
class BuildAgensiSkill extends Command
{
    protected $signature = 'agensi:build-skill
        {--check : vérifie seulement que la taxonomie de la skill est à jour}
        {--output= : chemin du zip (défaut : storage/app/agensi/saw-recruitment.zip)}';

    protected $description = 'Génère la taxonomie et le zip de la skill Agensi « saw-recruitment »';

    public const NAME = 'saw-recruitment';

    /** Fichiers acceptés dans le zip (Agensi signale les binaires). */
    private const EXTENSIONS = ['md', 'py', 'json'];

    public static function sourcePath(string $path = ''): string
    {
        return base_path('agensi/'.self::NAME.($path !== '' ? '/'.$path : ''));
    }

    public function handle(): int
    {
        $generated = $this->generatedFiles();

        if ($this->option('check')) {
            $stale = array_keys(array_filter($generated, fn ($content, $path) => ! File::exists(self::sourcePath($path))
                || File::get(self::sourcePath($path)) !== $content, ARRAY_FILTER_USE_BOTH));
            if ($stale) {
                $this->error('Taxonomie de la skill à régénérer (php artisan agensi:build-skill) : '.implode(', ', $stale));

                return self::FAILURE;
            }
            $this->info('Taxonomie de la skill à jour.');

            return self::SUCCESS;
        }

        foreach ($generated as $path => $content) {
            File::put(self::sourcePath($path), $content);
        }

        $output = $this->option('output') ?: storage_path('app/agensi/'.self::NAME.'.zip');
        File::ensureDirectoryExists(dirname($output));
        $count = $this->zip($output);

        $this->info("Skill empaquetée : {$output} ({$count} fichiers).");

        return self::SUCCESS;
    }

    /** @return array<string, string> chemin relatif => contenu */
    public function generatedFiles(): array
    {
        $taxonomy = SkillCatalog::taxonomy();

        $json = json_encode([
            'generated_by' => 'Saw Cvthèque (php artisan agensi:build-skill)',
            'aliases' => $taxonomy['aliases'],
            'implies' => $taxonomy['implies'],
            'ambiguous' => $taxonomy['ambiguous'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

        return [
            'scripts/skills_taxonomy.json' => $json,
            'references/skills-taxonomy.md' => $this->markdown($taxonomy),
        ];
    }

    private function markdown(array $taxonomy): string
    {
        $byCanonical = [];
        foreach ($taxonomy['aliases'] as $key => $canonical) {
            if ($key !== SkillCatalog::key($canonical)) {
                $byCanonical[$canonical][] = $key;
            }
        }
        ksort($byCanonical, SORT_NATURAL | SORT_FLAG_CASE);

        $lines = [
            '# Skills taxonomy',
            '',
            'Generated from the Saw Cvthèque platform (`php artisan agensi:build-skill`): do not edit by hand.',
            '',
            'Skills are compared by key: lowercase, accents removed, only `a-z 0-9 # +` kept ("Tailwind CSS" = "tailwindcss"). A skill not listed here keeps the name written in the CV or offer.',
            '',
            '## Aliases',
            '',
            '| Canonical name | Also written (keys) |',
            '|---|---|',
        ];
        foreach ($byCanonical as $canonical => $keys) {
            sort($keys);
            $lines[] = '| '.$canonical.' | '.implode(', ', array_map(fn ($k) => "`{$k}`", $keys)).' |';
        }

        $lines = array_merge($lines, [
            '',
            '## Implications',
            '',
            'A declared skill implies these ones (transitively). An implied skill counts for half in the score and is reported as "deduced".',
            '',
            '| Skill | Implies |',
            '|---|---|',
        ]);
        foreach ($taxonomy['implies'] as $skill => $targets) {
            $lines[] = '| '.$skill.' | '.implode(', ', $targets).' |';
        }

        $lines = array_merge($lines, [
            '',
            '## Ambiguous names',
            '',
            'When reading a job offer, '.implode(', ', array_map(fn ($n) => "\"{$n}\"", $taxonomy['ambiguous'])).' are common words: count them as skills only when the context is clearly technical (".NET", "Go developer", "R / Python").',
            '',
        ]);

        return implode("\n", $lines);
    }

    private function zip(string $output): int
    {
        if (File::exists($output)) {
            File::delete($output);
        }

        $zip = new ZipArchive;
        if ($zip->open($output, ZipArchive::CREATE) !== true) {
            throw new \RuntimeException("Impossible de créer {$output}.");
        }

        $files = collect(File::allFiles(self::sourcePath()))
            ->filter(fn (SplFileInfo $file) => in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)
                && ! str_contains($file->getRelativePath(), '__pycache__'))
            ->sortBy(fn (SplFileInfo $file) => $file->getRelativePathname());

        foreach ($files as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            $zip->addFile($file->getPathname(), self::NAME.'/'.$relative);
        }
        $zip->close();

        return $files->count();
    }
}
