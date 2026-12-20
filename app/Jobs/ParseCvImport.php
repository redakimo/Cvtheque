<?php

namespace App\Jobs;

use App\Models\CvImport;
use App\Services\AiCvExtractor;
use App\Services\AiExtractionException;
use App\Services\CVParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Analyse un CV téléversé : texte extrait localement, puis structuré par l'IA
 * si elle est activée et si le candidat y a consenti, sinon par mots-clés.
 * Le fichier source est supprimé dès que l'analyse est terminée.
 */
class ParseCvImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** L'appel à l'IA gère ses propres reprises ; ici, une seule tentative. */
    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public CvImport $cvImport)
    {
    }

    public function handle(CVParserService $parser, AiCvExtractor $ai): void
    {
        $import = $this->cvImport;
        $import->update(['status' => 'processing']);

        $tmp = tempnam(sys_get_temp_dir(), 'cv');
        try {
            file_put_contents($tmp, Storage::disk('minio')->get($import->file_path));
            $text = $parser->extractText($tmp, $import->mime_type);
        } catch (\Throwable $e) {
            Log::warning('Import de CV : lecture impossible', ['import' => $import->id, 'error' => $e->getMessage()]);
            $import->update(['status' => 'failed', 'notice' => __('cv.unreadable')]);
            $import->deleteSourceFile();

            return;
        } finally {
            @unlink($tmp);
        }

        // Les coordonnées sont toujours extraites localement
        $result = $parser->extractWithKeywords($text);
        $usedParser = 'keywords';
        $notice = null;

        if ($import->ai_consent && $ai->isAvailable()) {
            try {
                $aiResult = $ai->extract($text, $result['contact']);
                $aiResult['contact'] = $result['contact'];
                $result = $aiResult;
                $usedParser = 'ai';
            } catch (AiExtractionException $e) {
                Log::warning('Import de CV : analyse IA en échec, repli sur les mots-clés', [
                    'import' => $import->id,
                    'error' => $e->getMessage(),
                ]);
                $notice = __('cv.ai_fallback');
            }
        }

        $import->update([
            'status' => 'done',
            'parser' => $usedParser,
            'result' => $result,
            'notice' => $notice,
        ]);
        $import->deleteSourceFile();
    }

    public function failed(?\Throwable $e): void
    {
        $this->cvImport->update(['status' => 'failed', 'notice' => __('cv.parse_failed')]);
        $this->cvImport->deleteSourceFile();
    }
}
